/**
 * A note pinned on a post.
 */
export interface Note {
  /** Note id */
  id: number;
  /** Post the note belongs to */
  post_id: number;
  /** Left edge in pixels */
  x: number;
  /** Top edge in pixels */
  y: number;
  /** Width in pixels */
  width: number;
  /** Height in pixels */
  height: number;
  /** Note body */
  body: string;
  /** Creation time */
  created_at: string;
  /** Last update time */
  updated_at: string;
  /** Id of the user who created the note */
  creator_id: number;
  /** Whether the note is currently shown */
  is_active: boolean;
  /** Note version */
  version: number;
}

/**
 * Options for the note version endpoint.
 */
export interface NoteHistoryOptions {
  /** Page size */
  limit?: number;
  /** Page number */
  page?: number;
  /** Post id */
  postId?: number;
  /** Note id */
  id?: number;
}
