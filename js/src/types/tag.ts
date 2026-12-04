/**
 * A tag.
 */
export interface Tag {
  /** Tag id */
  id: number;
  /** Tag name */
  name: string;
  /** Number of posts carrying the tag */
  count: number;
  /** Type: 0 general, 1 artist, 3 copyright, 4 character, 5 circle, 6 faults */
  type: number;
  /** Whether the tag meaning is ambiguous */
  ambiguous: boolean;
}

/**
 * Options for the tag list endpoint.
 */
export interface TagsOptions {
  /** Page size, 0 returns every tag */
  limit?: number;
  /** Page number */
  page?: number;
  /** Ordering */
  order?: 'name' | 'count' | 'date';
  /** Tag id */
  id?: number;
  /** Return tags with an id greater than this value */
  afterId?: number;
  /** Exact tag name */
  name?: string;
  /** Match any tag whose name contains this fragment */
  namePattern?: string;
}
