import type { ClientOptions } from './config.js';
import { createRequire } from 'node:module';
import { resolveOptions } from './config.js';
import { YandeError } from './errors.js';

/** Package version, read from package.json so it never drifts from the release */
const { version: PACKAGE_VERSION } = createRequire(import.meta.url)('../package.json') as { version: string };

/** User agent sent with every request */
const USER_AGENT = `yande-client/${PACKAGE_VERSION} (+https://github.com/Steven-Qiang/yande-client)`;

/**
 * Perform a GET against the API and decode the JSON body.
 *
 * @typeParam T - expected payload type
 * @param path - endpoint path such as `/post.json`
 * @param query - query parameters, appended in insertion order
 * @param options - per-call connection overrides
 * @returns the decoded payload
 * @throws YandeError when the request fails, the status is not 2xx or the body is not JSON
 */
export async function request<T>(
  path: string,
  query: Record<string, string | number> = {},
  options: ClientOptions = {},
): Promise<T> {
  const resolved = resolveOptions(options);
  const url = new URL(`${resolved.endpoint}${path}`);
  for (const [key, value] of Object.entries(query)) {
    url.searchParams.set(key, String(value));
  }

  let response: Response;
  try {
    response = await resolved.fetch(url, {
      headers: {
        'Accept': 'application/json',
        'User-Agent': USER_AGENT,
      },
      signal: AbortSignal.timeout(resolved.timeout),
    });
  } catch (error) {
    const reason = error instanceof Error ? error.message : String(error);
    throw new YandeError(`request failed: ${reason}`);
  }

  if (!response.ok) {
    throw new YandeError(`unexpected HTTP status: ${response.status}`, response.status);
  }

  const text = await response.text();
  if (text.trimStart().startsWith('<')) {
    throw new YandeError('unexpected HTML response, the record probably does not exist', response.status);
  }

  let body: unknown;
  try {
    body = JSON.parse(text);
  } catch {
    throw new YandeError('response is not valid JSON', response.status);
  }

  return body as T;
}
