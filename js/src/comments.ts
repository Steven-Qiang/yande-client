import type { ClientOptions } from './config.js';
import type { Comment } from './types/comment.js';
import type { Result } from './types/common.js';
import { asArray, requireId } from './helpers.js';
import { request } from './request.js';

/** Path of the comment list endpoint */
const PATH = '/comment.json';

/**
 * List comments of a post.
 *
 * @param postId - post the comments belong to
 * @param options - per-call connection overrides
 * @returns the comments of that post
 */
export async function list(postId: number | string, options: ClientOptions = {}): Promise<Result<Comment[]>> {
  const rows = await request<Comment[]>(PATH, { post_id: requireId(postId, 'postId') }, options);

  return { message: '', data: asArray<Comment>(rows) };
}
