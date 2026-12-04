/** Default page size for list endpoints */
export const DEFAULT_LIMIT = 40;

/** Maximum page size the post endpoint returns */
export const MAX_LIMIT = 100;

/** Allowed values for tag ordering */
export const ORDERS = ['name', 'count', 'date'] as const;

/** Tag types accepted by the related-tags endpoint */
export const TAG_TYPES = ['general', 'artist', 'copyright', 'character'] as const;

/** Tag type ids as returned by the API */
export const TAG_TYPE_IDS = [0, 1, 3, 4, 5, 6] as const;

/** Ordering accepted by the tag endpoints */
export type Order = (typeof ORDERS)[number];

/** Tag type accepted by the related-tags endpoint */
export type TagType = (typeof TAG_TYPES)[number];

/** Tag type id returned by the API */
export type TagTypeId = (typeof TAG_TYPE_IDS)[number];
