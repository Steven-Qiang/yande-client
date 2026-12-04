import type { ClientOptions } from './config.js';
import type { Post, RawPost } from './types/post.js';
import { resolveOptions } from './config.js';
import { DEFAULT_LIMIT, MAX_LIMIT } from './constants.js';

/**
 * Resolve the endpoint a call is going to hit.
 *
 * The same options object is passed to {@link request}, so this stays in step
 * with the url that was actually requested.
 *
 * @param options - per-call connection overrides
 * @returns the API base URL without a trailing slash
 */
export function endpointOf(options: ClientOptions = {}): string {
  return resolveOptions(options).endpoint;
}

/** Single letter rating to the label used in the alt text */
const RATING_LABELS: Record<string, string> = {
  s: 'Safe',
  q: 'Questionable',
  e: 'Explicit',
};

/**
 * Normalize an endpoint payload to an array.
 *
 * @typeParam T - row type
 * @param value - payload returned by the endpoint
 * @returns the payload when it is an array, an empty array otherwise
 */
export function asArray<T>(value: unknown): T[] {
  return Array.isArray(value) ? (value as T[]) : [];
}

/**
 * Build the alt text out of the raw post fields.
 *
 * @param row - raw post
 * @returns a single line description
 */
export function buildAlt(row: RawPost): string {
  const rating = RATING_LABELS[row.rating ?? ''] ?? 'Unknown';
  const user = (row.author ?? '') === '' ? 'anonymous' : (row.author as string);

  return `Rating: ${rating} Score: ${row.score ?? 0} Tags: ${row.tags ?? ''} User: ${user}`;
}

/**
 * Map raw post fields to the public shape.
 *
 * @param endpoint - API base URL, used to build the detail page link
 * @param rows - raw posts from the API
 * @returns the mapped posts
 */
export function mapPosts(endpoint: string, rows: RawPost[]): Post[] {
  const data: Post[] = [];

  for (const row of rows) {
    const id = String(row.id ?? '');
    if (id === '') {
      continue;
    }
    data.push({
      id,
      show: `${endpoint}/post/show/${id}`,
      alt: buildAlt(row),
      thumb: String(row.preview_url ?? ''),
      large: String(row.file_url ?? ''),
      sample: String(row.sample_url ?? ''),
      jpeg: String(row.jpeg_url ?? ''),
      rating: String(row.rating ?? ''),
      score: Number(row.score ?? 0),
      tags: String(row.tags ?? ''),
      width: Number(row.width ?? 0),
      height: Number(row.height ?? 0),
      fileSize: Number(row.file_size ?? 0),
      fileExt: String(row.file_ext ?? ''),
      source: String(row.source ?? ''),
      author: String(row.author ?? ''),
      createdAt: Number(row.created_at ?? 0),
      parentId: row.parent_id === null || row.parent_id === undefined ? null : Number(row.parent_id),
      hasChildren: Boolean(row.has_children),
    });
  }

  return data;
}

/**
 * Validate an id argument.
 *
 * @param id - value to validate
 * @param name - argument name used in the error message
 * @returns the value as a positive integer
 */
export function requireId(id: number | string, name: string): number {
  const normalized = Number(id);
  if (!Number.isInteger(normalized) || normalized <= 0) {
    throw new TypeError(`${name} must be a positive integer`);
  }

  return normalized;
}

/**
 * Clamp a page number to the smallest allowed value.
 *
 * @param page - requested page
 * @returns a page number of at least 1
 */
export function normalizePage(page: number): number {
  return page < 1 ? 1 : Math.floor(page);
}

/**
 * Clamp a page size to the allowed range.
 *
 * @param limit - requested page size
 * @returns a page size between 1 and the maximum
 */
export function normalizeLimit(limit: number): number {
  if (limit < 1) {
    return DEFAULT_LIMIT;
  }

  return limit > MAX_LIMIT ? MAX_LIMIT : Math.floor(limit);
}
