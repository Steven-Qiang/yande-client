import type { ClientOptions } from './config.js';
import type { Result } from './types/common.js';
import type { Post, PostsOptions, PostV2Response, RawPost } from './types/post.js';
import { DEFAULT_LIMIT } from './constants.js';
import { endpointOf, mapPosts, normalizeLimit, normalizePage, requireId } from './helpers.js';
import { request } from './request.js';

/** Path of the post endpoints */
const PATH = '/post.json';

/**
 * Fetch posts from the front page.
 *
 * @param page - page number, values below 1 are clamped to 1
 * @param limit - page size, capped at 100
 * @param options - per-call connection overrides
 * @returns the posts of the requested page
 */
export async function index(page = 1, limit = DEFAULT_LIMIT, options: ClientOptions = {}): Promise<Result<Post[]>> {
  const rows = await request<RawPost[]>(
    PATH,
    { page: normalizePage(page), limit: normalizeLimit(limit) },
    options,
  );

  return { message: '', data: mapPosts(endpointOf(options), rows) };
}

/**
 * Fetch posts carrying a tag.
 *
 * @param tag - tag name, may not be empty
 * @param page - page number, values below 1 are clamped to 1
 * @param limit - page size, capped at 100
 * @param options - per-call connection overrides
 * @returns the posts carrying that tag
 */
export async function tag(
  tag: string,
  page = 1,
  limit = DEFAULT_LIMIT,
  options: ClientOptions = {},
): Promise<Result<Post[]>> {
  const trimmed = tag.trim();
  if (trimmed === '') {
    throw new TypeError('tag must not be empty');
  }

  const rows = await request<RawPost[]>(
    PATH,
    { tags: trimmed, page: normalizePage(page), limit: normalizeLimit(limit) },
    options,
  );

  return { message: '', data: mapPosts(endpointOf(options), rows) };
}

/**
 * Fetch a single post by id.
 *
 * @param id - post id, must be positive
 * @param options - per-call connection overrides
 * @returns the post, or null when it does not exist
 */
export async function get(id: number | string, options: ClientOptions = {}): Promise<Result<Post | null>> {
  const rows = await request<RawPost[]>(PATH, { tags: `id:${requireId(id, 'id')}`, limit: 1 }, options);
  const data = mapPosts(endpointOf(options), rows);

  return { message: '', data: data[0] ?? null };
}

/**
 * List posts with any search expression the web site accepts.
 *
 * @param query - search tags, pagination and the optional v2 switches
 * @param options - per-call connection overrides
 * @returns mapped posts, or the raw v2 payload when apiVersion is 2
 */
export async function list(
  query: PostsOptions = {},
  options: ClientOptions = {},
): Promise<Result<Post[] | PostV2Response>> {
  const params: Record<string, string | number> = {};

  if (query.tags) {
    params.tags = query.tags;
  }
  if (query.page !== undefined) {
    params.page = normalizePage(query.page);
  }
  if (query.limit !== undefined) {
    params.limit = normalizeLimit(query.limit);
  }

  const apiVersion = query.apiVersion ?? 1;
  if (apiVersion === 2) {
    params.api_version = 2;
    if (query.includeTags) {
      params.include_tags = 1;
    }
    if (query.includePools) {
      params.include_pools = 1;
    }
  } else if (apiVersion !== 1) {
    throw new TypeError('apiVersion must be 1 or 2');
  }

  const payload = await request<RawPost[] | PostV2Response>(PATH, params, options);

  if (apiVersion === 2) {
    return { message: '', data: payload as PostV2Response };
  }

  return { message: '', data: mapPosts(endpointOf(options), payload as RawPost[]) };
}
