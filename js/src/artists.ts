import type { ClientOptions } from './config.js';
import type { Artist, ArtistOptions } from './types/artist.js';
import type { Result } from './types/common.js';
import { asArray } from './helpers.js';
import { request } from './request.js';

/** Path of the artist list endpoint */
const PATH = '/artist.json';

/**
 * List artists.
 *
 * @param query - name fragment, ordering and page
 * @param options - per-call connection overrides
 * @returns the matching artists
 */
export async function list(query: ArtistOptions = {}, options: ClientOptions = {}): Promise<Result<Artist[]>> {
  const params: Record<string, string | number> = {};

  if (query.name) params.name = query.name;
  if (query.order !== undefined) {
    if (query.order !== 'date' && query.order !== 'name') {
      throw new TypeError('order must be date or name');
    }
    params.order = query.order;
  }
  if (query.page !== undefined) params.page = query.page;

  const rows = await request<Artist[]>(PATH, params, options);

  return { message: '', data: asArray<Artist>(rows) };
}
