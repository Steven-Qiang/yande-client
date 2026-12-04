import type { ClientOptions } from './config.js';
import type { Result } from './types/common.js';
import type { WikiOptions, WikiPage } from './types/wiki.js';
import { asArray } from './helpers.js';
import { request } from './request.js';

/** Path of the wiki list endpoint */
const PATH = '/wiki.json';

/**
 * List wiki pages.
 *
 * @param query - ordering, search phrase and pagination
 * @param options - per-call connection overrides
 * @returns the matching pages
 */
export async function list(query: WikiOptions = {}, options: ClientOptions = {}): Promise<Result<WikiPage[]>> {
  const params: Record<string, string | number> = {};

  if (query.order !== undefined) {
    if (query.order !== 'title' && query.order !== 'date') {
      throw new TypeError('order must be title or date');
    }
    params.order = query.order;
  }
  if (query.limit !== undefined) params.limit = query.limit;
  if (query.page !== undefined) params.page = query.page;
  if (query.query) params.query = query.query;

  const rows = await request<WikiPage[]>(PATH, params, options);

  return { message: '', data: asArray<WikiPage>(rows) };
}
