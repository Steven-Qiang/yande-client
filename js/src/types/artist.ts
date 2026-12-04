/**
 * An artist.
 */
export interface Artist {
  /** Artist id */
  id: number;
  /** Artist name */
  name: string;
  /** Artist this one is an alias of, null when it is not an alias */
  alias_id: number | null;
  /** Circle the artist belongs to, null when there is none */
  group_id: number | null;
  /** Related homepages, empty array when there is none */
  urls: string[];
}

/**
 * Options for the artist list endpoint.
 */
export interface ArtistOptions {
  /** Artist name or fragment of it */
  name?: string;
  /** Ordering */
  order?: 'date' | 'name';
  /** Page number */
  page?: number;
}
