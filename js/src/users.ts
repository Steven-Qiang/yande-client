import type { ClientOptions } from './config.js';
import type { Result } from './types/common.js';
import type { User, UserOptions } from './types/user.js';
import { asArray } from './helpers.js';
import { request } from './request.js';

/** Path of the user lookup endpoint */
const PATH = '/user.json';

/**
 * Look users up by id or name.
 *
 * @param query - id or name to look for
 * @param options - per-call connection overrides
 * @returns the matching users
 */
export async function list(query: UserOptions = {}, options: ClientOptions = {}): Promise<Result<User[]>> {
  const params: Record<string, string | number> = {};

  if (query.id !== undefined) params.id = query.id;
  if (query.name) params.name = query.name;

  const rows = await request<User[]>(PATH, params, options);

  return { message: '', data: asArray<User>(rows) };
}
