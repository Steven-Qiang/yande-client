/**
 * A comment on a post.
 */
export interface Comment {
  /** Comment id */
  id: number;
  /** Post the comment belongs to */
  post_id: number;
  /** Comment body */
  body: string;
  /** Name of the author */
  creator: string;
  /** Id of the author */
  creator_id: number;
  /** Creation time */
  created_at: string;
}
