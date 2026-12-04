/**
 * A forum topic.
 */
export interface Thread {
  /** Topic id */
  id: number;
  /** Topic title */
  title: string;
  /** Topic body */
  body: string;
  /** Name of the author */
  creator: string;
  /** Id of the author */
  creator_id: number;
  /** Parent topic id, null for a top level topic */
  parent_id: number | null;
  /** Last update time */
  updated_at: string;
  /** Number of reply pages */
  pages: number;
}
