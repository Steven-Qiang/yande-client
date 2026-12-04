import { YandeError } from './errors.js';

export interface ClientOptions {
    /** API base URL, defaults to https://yande.re */
    endpoint?: string;
    /** Per-request timeout in milliseconds, defaults to 20000 */
    timeout?: number;
    /** Custom fetch implementation, mainly for tests */
    fetch?: typeof globalThis.fetch;
}

export interface Post {
    id: string;
    show: string;
    alt: string;
    thumb: string;
    large: string;
}

export interface Tag {
    count: string;
    name: string;
    type: string;
}

export interface ListResult<T> {
    /** Empty string on success, "no data" when nothing matched */
    message: string;
    data: T[];
}

export const DEFAULT_LIMIT = 40;
export const MAX_LIMIT = 100;
export const ORDERS = ['name', 'count', 'date'] as const;
export const TYPES = [0, 1, 3, 4, 5, 6] as const;

export type Order = (typeof ORDERS)[number];
export type TagType = (typeof TYPES)[number];

const RATING_LABELS: Record<string, string> = {
    s: 'Safe',
    q: 'Questionable',
    e: 'Explicit',
};

interface RawPost {
    id?: number | string;
    tags?: string;
    score?: number;
    rating?: string;
    author?: string;
    preview_url?: string;
    file_url?: string;
}

interface RawTag {
    count?: number;
    name?: string;
    type?: number;
}

export class YandeClient {
    private readonly endpoint: string;
    private readonly timeout: number;
    private readonly doFetch: typeof globalThis.fetch;

    constructor(options: ClientOptions = {}) {
        this.endpoint = (options.endpoint ?? 'https://yande.re').replace(/\/+$/, '');
        this.timeout = options.timeout ?? 20000;
        this.doFetch = options.fetch ?? globalThis.fetch;
    }

    /** Fetch the front page posts */
    async index(page = 1, limit = DEFAULT_LIMIT): Promise<ListResult<Post>> {
        return this.posts({ page: this.normalizePage(page), limit: this.normalizeLimit(limit) });
    }

    /** Fetch posts for a tag */
    async tag(tag: string, page = 1, limit = DEFAULT_LIMIT): Promise<ListResult<Post>> {
        const trimmed = tag.trim();
        if (trimmed === '') {
            throw new TypeError('tag must not be empty');
        }

        return this.posts({
            tags: trimmed,
            page: this.normalizePage(page),
            limit: this.normalizeLimit(limit),
        });
    }

    /** Search tags */
    async searchTag(
        keyword: string,
        order: Order = 'name',
        type: TagType = 0,
        limit = DEFAULT_LIMIT,
    ): Promise<ListResult<Tag>> {
        const trimmed = keyword.trim();
        if (trimmed === '') {
            throw new TypeError('keyword must not be empty');
        }
        if (!ORDERS.includes(order)) {
            throw new TypeError(`order must be one of: ${ORDERS.join(', ')}`);
        }
        if (!TYPES.includes(type)) {
            throw new TypeError(`type must be one of: ${TYPES.join(', ')}`);
        }

        const rows = await this.request<RawTag[]>('/tag.json', {
            name: trimmed,
            order,
            type,
            limit: this.normalizeLimit(limit),
        });

        const data: Tag[] = rows.map((row) => ({
            count: String(row.count ?? ''),
            name: String(row.name ?? ''),
            type: String(row.type ?? ''),
        }));

        return { message: '', data };
    }

    private async posts(query: Record<string, string | number>): Promise<ListResult<Post>> {
        const rows = await this.request<RawPost[]>('/post.json', query);

        const data: Post[] = [];
        for (const row of rows) {
            const id = String(row.id ?? '');
            if (id === '') {
                continue;
            }
            data.push({
                id,
                show: `${this.endpoint}/post/show/${id}`,
                alt: this.buildAlt(row),
                thumb: String(row.preview_url ?? ''),
                large: String(row.file_url ?? ''),
            });
        }

        if (data.length === 0) {
            return { message: 'no data', data: [] };
        }

        return { message: '', data };
    }

    private buildAlt(row: RawPost): string {
        const rating = RATING_LABELS[row.rating ?? ''] ?? 'Unknown';
        const user = (row.author ?? '') === '' ? 'anonymous' : (row.author as string);

        return `Rating: ${rating} Score: ${row.score ?? 0} Tags: ${row.tags ?? ''} User: ${user}`;
    }

    private async request<T>(path: string, query: Record<string, string | number>): Promise<T> {
        const url = new URL(`${this.endpoint}${path}`);
        for (const [key, value] of Object.entries(query)) {
            url.searchParams.set(key, String(value));
        }

        let response: Response;
        try {
            response = await this.doFetch(url, {
                headers: {
                    Accept: 'application/json',
                    'User-Agent': 'yande-client/1.0 (+https://github.com/Steven-Qiang/yande-client)',
                },
                signal: AbortSignal.timeout(this.timeout),
            });
        } catch (error) {
            const reason = error instanceof Error ? error.message : String(error);
            throw new YandeError(`request failed: ${reason}`);
        }

        if (!response.ok) {
            throw new YandeError(`unexpected HTTP status: ${response.status}`, response.status);
        }

        const body: unknown = await response.json();
        if (!Array.isArray(body)) {
            throw new YandeError('response JSON is not an array');
        }

        return body as T;
    }

    private normalizePage(page: number): number {
        return page < 1 ? 1 : Math.floor(page);
    }

    private normalizeLimit(limit: number): number {
        if (limit < 1) {
            return DEFAULT_LIMIT;
        }

        return limit > MAX_LIMIT ? MAX_LIMIT : Math.floor(limit);
    }
}