/**
 * A wiki page.
 */
export interface WikiPage {
  /** Page id */
  id: number;
  /** Page title */
  title: string;
  /** Page body */
  body: string;
  /** Creation time */
  created_at: string;
  /** Last update time */
  updated_at: string;
  /** Id of the user who last updated the page */
  updater_id: number;
  /** Whether the page is locked */
  locked: boolean;
  /** Page version */
  version: number;
}

/**
 * Options for the wiki list endpoint.
 */
export interface WikiOptions {
  /** Ordering */
  order?: 'title' | 'date';
  /** Page size */
  limit?: number;
  /** Page number */
  page?: number;
  /** Search phrase */
  query?: string;
}
