import { createWriteStream } from 'node:fs';
import { mkdir } from 'node:fs/promises';
import { dirname, join } from 'node:path';
import { pipeline } from 'node:stream/promises';
import { fileURLToPath } from 'node:url';

const root = dirname(dirname(fileURLToPath(import.meta.url)));
const target = join(root, 'tools', 'php-cs-fixer.phar');
const source = 'https://cs.symfony.com/download/php-cs-fixer-v3.phar';

await mkdir(dirname(target), { recursive: true });

const response = await fetch(source);
if (!response.ok || response.body === null) {
  throw new Error(`download failed: ${response.status}`);
}

await pipeline(response.body, createWriteStream(target));

console.log(`php-cs-fixer.phar saved to ${target}`);
