import type { ClientOptions } from './config.js';
import type { Result } from './types/common.js';
import type { FavoritedUsers } from './types/favorite.js';
import { requireId } from './helpers.js';
import { request } from './request.js';

/** Path of the favorites endpoint */
const PATH = '/favorite/list_users.json';

/**
 * List users who favorited a post.
 *
 * @param postId - post to look up
 * @param options - per-call connection overrides
 * @returns the favorited user names
 */
export async function list(postId: number | string, options: ClientOptions = {}): Promise<Result<FavoritedUsers>> {
  const payload = await request<FavoritedUsers>(PATH, { id: requireId(postId, 'postId') }, options);

  return { message: '', data: payload };
}
