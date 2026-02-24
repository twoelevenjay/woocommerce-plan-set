#!/usr/bin/env node

/**
 * Convert readme.md (GitHub markdown + WP.org header) to readme.txt.
 *
 * The source readme.md uses WP.org metadata format (=== Title ===, == Heading ==)
 * which is already compatible. This script copies and normalises it.
 */

const fs = require('fs');
const path = require('path');

const root = path.resolve(__dirname, '..', '..');
const src  = path.join(root, 'readme.md');
const dest = path.join(root, 'readme.txt');

let content = fs.readFileSync(src, 'utf8');

// Convert GitHub-style fenced code blocks to WP.org indented blocks.
content = content.replace(/```[\w]*\n([\s\S]*?)```/g, function (match, code) {
	return code
		.split('\n')
		.map(line => '    ' + line)
		.join('\n');
});

fs.writeFileSync(dest, content, 'utf8');
console.log('Generated readme.txt from readme.md');
