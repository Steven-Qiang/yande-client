/**
 * A post as returned by yande.re, with the raw fields mapped to a stable shape.
 */
export interface Post {
  /** Post id */
  id: string;
  /** Post detail page */
  show: string;
  /** Description text used by listings */
  alt: string;
  /** Thumbnail url */
  thumb: string;
  /** Original file url */
  large: string;
  /** Preview url, long edge around 1500px */
  sample: string;
  /** JPEG url, empty for very large files */
  jpeg: string;
  /** Rating: s safe, q questionable, e explicit */
  rating: string;
  /** User score, can be negative */
  score: number;
  /** Space separated tag list */
  tags: string;
  /** Width in pixels */
  width: number;
  /** Height in pixels */
  height: number;
  /** File size in bytes */
  fileSize: number;
  /** File extension */
  fileExt: string;
  /** Upstream source url */
  source: string;
  /** Uploader name, empty string when anonymous */
  author: string;
  /** Upload time as a second precision timestamp */
  createdAt: number;
  /** Parent post id, null when there is none */
  parentId: number | null;
  /** Whether the post has children */
  hasChildren: boolean;
}

/**
 * Raw post fields as delivered by the API, only used while mapping.
 */
export interface RawPost {
  /** Post id */
  id?: number | string;
  /** Space separated tag list */
  tags?: string;
  /** User score */
  score?: number;
  /** Single letter rating */
  rating?: string;
  /** Uploader name */
  author?: string;
  /** Thumbnail url */
  preview_url?: string;
  /** Original file url */
  file_url?: string;
  /** Preview url */
  sample_url?: string;
  /** JPEG url */
  jpeg_url?: string;
  /** Width in pixels */
  width?: number;
  /** Height in pixels */
  height?: number;
  /** File size in bytes */
  file_size?: number;
  /** File extension */
  file_ext?: string;
  /** Upstream source url */
  source?: string;
  /** Upload time as a second precision timestamp */
  created_at?: number;
  /** Parent post id */
  parent_id?: number | null;
  /** Whether the post has children */
  has_children?: boolean;
}

/**
 * Options accepted by the post list endpoint.
 */
export interface PostsOptions {
  /** Search tags, every meta tag the site supports works here */
  tags?: string;
  /** Page number, values below 1 are clamped to 1 */
  page?: number;
  /** Page size, capped at 100 */
  limit?: number;
  /** 2 switches to the v2 payload */
  apiVersion?: 1 | 2;
  /** v2 only: include the type of every tag */
  includeTags?: boolean;
  /** v2 only: include the pool membership of every post */
  includePools?: boolean;
}

/**
 * Payload returned when `apiVersion` is 2.
 */
export interface PostV2Response {
  /** Posts, not mapped */
  posts: RawPost[];
  /** Pool to post relations */
  pool_posts: unknown[];
  /** Pool metadata */
  pools: unknown[];
  /** Tag name to tag type map */
  tags: Record<string, string>;
}
