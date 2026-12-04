import type { ClientOptions } from './config.js';
import type { Result } from './types/common.js';
import type { Pool, PoolDetail, PoolOptions } from './types/pool.js';
import type { RawPost } from './types/post.js';
import { asArray, endpointOf, mapPosts, normalizePage, requireId } from './helpers.js';
import { request } from './request.js';

/** Path of the pool list endpoint */
const PATH = '/pool.json';

/** Path of the pool detail endpoint */
const DETAIL_PATH = '/pool/show.json';

/**
 * List pools.
 *
 * @param query - title fragment and page
 * @param options - per-call connection overrides
 * @returns the matching pools
 */
export async function list(query: PoolOptions = {}, options: ClientOptions = {}): Promise<Result<Pool[]>> {
  const params: Record<string, string | number> = {};

  if (query.query) params.query = query.query;
  if (query.page !== undefined) params.page = query.page;

  const rows = await request<Pool[]>(PATH, params, options);

  return { message: '', data: asArray<Pool>(rows) };
}

/**
 * Fetch a pool together with its posts.
 *
 * @param id - pool id, must be positive
 * @param page - page of the pool
 * @param options - per-call connection overrides
 * @returns the pool and its mapped posts
 */
export async function get(
  id: number | string,
  page = 1,
  options: ClientOptions = {},
): Promise<Result<PoolDetail>> {
  const payload = await request<PoolDetail & { posts?: RawPost[] }>(
    DETAIL_PATH,
    { id: requireId(id, 'id'), page: normalizePage(page) },
    options,
  );

  return {
    message: '',
    data: { ...payload, posts: mapPosts(endpointOf(options), payload.posts ?? []) },
  };
}
