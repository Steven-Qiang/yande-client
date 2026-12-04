import type { ClientOptions } from './config.js';
import type { Order, TagType, TagTypeId } from './constants.js';
import type { Result } from './types/common.js';
import type { Tag, TagsOptions } from './types/tag.js';
import { DEFAULT_LIMIT, ORDERS, TAG_TYPE_IDS, TAG_TYPES } from './constants.js';
import { asArray } from './helpers.js';
import { request } from './request.js';

/** Path of the tag list endpoint */
const PATH = '/tag.json';

/** Path of the related-tags endpoint */
const RELATED_PATH = '/tag/related.json';

/**
 * List tags.
 *
 * @param query - filters, ordering and pagination
 * @param options - per-call connection overrides
 * @returns the matching tags
 */
export async function list(query: TagsOptions = {}, options: ClientOptions = {}): Promise<Result<Tag[]>> {
  const params: Record<string, string | number> = {};

  if (query.order !== undefined) {
    if (!ORDERS.includes(query.order)) {
      throw new TypeError(`order must be one of: ${ORDERS.join(', ')}`);
    }
    params.order = query.order;
  }
  if (query.limit !== undefined) params.limit = query.limit;
  if (query.page !== undefined) params.page = query.page;
  if (query.id !== undefined) params.id = query.id;
  if (query.afterId !== undefined) params.after_id = query.afterId;
  if (query.name) params.name = query.name;
  if (query.namePattern) params.name_pattern = query.namePattern;

  const rows = await request<Tag[]>(PATH, params, options);

  return { message: '', data: asArray<Tag>(rows) };
}

/**
 * Search tags by a name fragment and keep the requested type.
 *
 * @param keyword - fragment matched against tag names
 * @param order - ordering accepted by the tag endpoint
 * @param type - tag type id to keep
 * @param limit - page size
 * @param options - per-call connection overrides
 * @returns the matching tags of that type
 */
export async function search(
  keyword: string,
  order: Order = 'name',
  type: TagTypeId = 0,
  limit = DEFAULT_LIMIT,
  options: ClientOptions = {},
): Promise<Result<Tag[]>> {
  const trimmed = keyword.trim();
  if (trimmed === '') {
    throw new TypeError('keyword must not be empty');
  }
  if (!ORDERS.includes(order)) {
    throw new TypeError(`order must be one of: ${ORDERS.join(', ')}`);
  }
  if (!TAG_TYPE_IDS.includes(type)) {
    throw new TypeError(`type must be one of: ${TAG_TYPE_IDS.join(', ')}`);
  }

  const all = await list({ namePattern: trimmed, order, limit }, options);

  return {
    message: all.message,
    data: all.data.filter((tag) => Number(tag.type) === type),
  };
}

/**
 * Fetch tags related to the given ones.
 *
 * @param tags - one tag name or a list of them
 * @param type - restrict relations to one tag type
 * @param options - per-call connection overrides
 * @returns a map keyed by the input tag
 */
export async function related(
  tags: string | string[],
  type?: TagType,
  options: ClientOptions = {},
): Promise<Result<Record<string, unknown>>> {
  const value = (Array.isArray(tags) ? tags.join(' ') : tags).trim();
  if (value === '') {
    throw new TypeError('tags must not be empty');
  }
  if (type !== undefined && !TAG_TYPES.includes(type)) {
    throw new TypeError(`type must be one of: ${TAG_TYPES.join(', ')}`);
  }

  const params: Record<string, string | number> = { tags: value };
  if (type !== undefined) {
    params.type = type;
  }

  const payload = await request<Record<string, unknown>>(RELATED_PATH, params, options);

  return { message: '', data: payload };
}
