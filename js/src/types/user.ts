/**
 * A user.
 */
export interface User {
  /** User id */
  id: number;
  /** User name */
  name: string;
}

/**
 * Options for the user lookup endpoint.
 */
export interface UserOptions {
  /** User id */
  id?: number;
  /** User name */
  name?: string;
}
