import type { ClientOptions } from './config.js';
import type { Result } from './types/common.js';
import type { Thread } from './types/thread.js';
import { asArray } from './helpers.js';
import { request } from './request.js';

/** Path of the forum endpoint */
const PATH = '/forum.json';

/**
 * List forum topics, or the replies to one topic.
 *
 * @param parentId - topic to list replies of, omit for top level topics
 * @param options - per-call connection overrides
 * @returns the topics or replies
 */
export async function list(parentId?: number, options: ClientOptions = {}): Promise<Result<Thread[]>> {
  const params: Record<string, string | number> = {};

  if (parentId !== undefined) params.parent_id = parentId;

  const rows = await request<Thread[]>(PATH, params, options);

  return { message: '', data: asArray<Thread>(rows) };
}
