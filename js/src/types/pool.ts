import type { Post } from './post.js';

/**
 * A pool.
 */
export interface Pool {
  /** Pool id */
  id: number;
  /** Pool name */
  name: string;
  /** Creation time */
  created_at: string;
  /** Last update time */
  updated_at: string;
  /** Id of the user who created the pool */
  user_id: number;
  /** Whether the pool is public */
  is_public: boolean;
  /** Number of posts in the pool */
  post_count: number;
  /** Pool description, may be empty */
  description: string;
}

/**
 * A pool together with its posts.
 */
export interface PoolDetail extends Pool {
  /** Posts of the pool */
  posts: Post[];
}

/**
 * Options for the pool list endpoint.
 */
export interface PoolOptions {
  /** Title fragment */
  query?: string;
  /** Page number */
  page?: number;
}
