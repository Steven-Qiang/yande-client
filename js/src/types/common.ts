/**
 * Wrapper every function resolves to.
 *
 * @typeParam T - payload type of the wrapped response
 */
export interface Result<T> {
  /** Empty string on success, carries a reason otherwise */
  message: string;
  /** The payload */
  data: T;
}
