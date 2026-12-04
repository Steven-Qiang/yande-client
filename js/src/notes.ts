import type { ClientOptions } from './config.js';
import type { Result } from './types/common.js';
import type { Note, NoteHistoryOptions } from './types/note.js';
import { asArray, requireId } from './helpers.js';
import { request } from './request.js';

/** Path of the note list endpoint */
const PATH = '/note.json';

/** Path of the note search endpoint */
const SEARCH_PATH = '/note/search.json';

/** Path of the note version endpoint */
const HISTORY_PATH = '/note/history.json';

/**
 * List notes attached to a post.
 *
 * @param postId - post the notes belong to
 * @param options - per-call connection overrides
 * @returns the notes of that post
 */
export async function list(postId: number | string, options: ClientOptions = {}): Promise<Result<Note[]>> {
  const rows = await request<Note[]>(PATH, { post_id: requireId(postId, 'postId') }, options);

  return { message: '', data: asArray<Note>(rows) };
}

/**
 * Search notes by body text.
 *
 * @param query - phrase matched against note bodies
 * @param options - per-call connection overrides
 * @returns the matching notes
 */
export async function search(query: string, options: ClientOptions = {}): Promise<Result<Note[]>> {
  const trimmed = query.trim();
  if (trimmed === '') {
    throw new TypeError('query must not be empty');
  }

  const rows = await request<Note[]>(SEARCH_PATH, { query: trimmed }, options);

  return { message: '', data: asArray<Note>(rows) };
}

/**
 * List versions of a note.
 *
 * @param query - note or post filter and pagination
 * @param options - per-call connection overrides
 * @returns the matching note versions
 */
export async function history(
  query: NoteHistoryOptions = {},
  options: ClientOptions = {},
): Promise<Result<Note[]>> {
  const params: Record<string, string | number> = {};

  if (query.limit !== undefined) params.limit = query.limit;
  if (query.page !== undefined) params.page = query.page;
  if (query.postId !== undefined) params.post_id = query.postId;
  if (query.id !== undefined) params.id = query.id;

  const rows = await request<Note[]>(HISTORY_PATH, params, options);

  return { message: '', data: asArray<Note>(rows) };
}
