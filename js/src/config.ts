/** Default API base URL */
const DEFAULT_ENDPOINT = 'https://yande.re';

/** Default request timeout in milliseconds */
const DEFAULT_TIMEOUT = 20000;

/**
 * Connection options, accepted by every function and by {@link configure}.
 */
export interface ClientOptions {
  /** API base URL, defaults to https://yande.re */
  endpoint?: string;
  /** Per-request timeout in milliseconds, defaults to 20000 */
  timeout?: number;
  /** Custom fetch implementation, mainly for tests */
  fetch?: typeof globalThis.fetch;
}

/** Options after the defaults have been applied */
export interface ResolvedOptions {
  /** API base URL without a trailing slash */
  endpoint: string;
  /** Per-request timeout in milliseconds */
  timeout: number;
  /** Fetch implementation to use */
  fetch: typeof globalThis.fetch;
}

const defaults: ResolvedOptions = {
  endpoint: DEFAULT_ENDPOINT,
  timeout: DEFAULT_TIMEOUT,
  fetch: globalThis.fetch,
};

/**
 * Override the defaults used by every module.
 *
 * @param options - endpoint, timeout and fetch override
 */
export function configure(options: ClientOptions): void {
  if (options.endpoint !== undefined) {
    defaults.endpoint = options.endpoint.replace(/\/+$/, '');
  }
  if (options.timeout !== undefined) {
    defaults.timeout = options.timeout;
  }
  if (options.fetch !== undefined) {
    defaults.fetch = options.fetch;
  }
}

/**
 * Merge per-call options over the current defaults.
 *
 * @param options - per-call overrides, may be omitted
 * @returns the effective connection options
 */
export function resolveOptions(options: ClientOptions = {}): ResolvedOptions {
  return {
    endpoint: (options.endpoint ?? defaults.endpoint).replace(/\/+$/, ''),
    timeout: options.timeout ?? defaults.timeout,
    fetch: options.fetch ?? defaults.fetch,
  };
}
