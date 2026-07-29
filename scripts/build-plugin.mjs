#!/usr/bin/env node

import { createHash } from 'node:crypto';
import {
	copyFile,
	lstat,
	mkdir,
	readFile,
	readdir,
	rm,
	writeFile,
} from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const SCRIPT_PATH = fileURLToPath(import.meta.url);

export const ROOT_DIRECTORY = path.resolve(path.dirname(SCRIPT_PATH), '..');
export const PLUGIN_SLUG = 'aomark-for-woocommerce';
export const REQUIRED_TOP_LEVEL_FILES = Object.freeze([
	'aomark-for-woocommerce.php',
	'LICENSE',
	'README.md',
	'readme.txt',
]);
export const REQUIRED_DIRECTORIES = Object.freeze([
	'assets',
	'includes',
]);
export const OPTIONAL_DIRECTORIES = Object.freeze([
	'languages',
]);
export const NPM_PACKAGE_FILES = Object.freeze([
	'aomark-for-woocommerce.php',
	'assets/',
	'includes/',
	'languages/',
	'LICENSE',
	'README.md',
	'readme.txt',
]);

const BUILD_ROOT = path.join(ROOT_DIRECTORY, '.build');
const STAGING_DIRECTORY = path.join(BUILD_ROOT, PLUGIN_SLUG);
const DIST_DIRECTORY = path.join(ROOT_DIRECTORY, 'dist');
const ZIP_PATH = path.join(DIST_DIRECTORY, `${PLUGIN_SLUG}.zip`);
const CHECKSUM_PATH = `${ZIP_PATH}.sha256`;

const FORBIDDEN_SEGMENTS = new Set([
	'.git',
	'.github',
	'.idea',
	'.vscode',
	'build',
	'coverage',
	'dist',
	'node_modules',
	'tests',
]);
const FORBIDDEN_FILE_NAMES = new Set([
	'.DS_Store',
	'Thumbs.db',
	'wp-config.php',
]);
const FORBIDDEN_FILE_PATTERN = /(?:^|\/)\.env(?:\.|$)|\.(?:bak|log|map|sql|sqlite|swp|swo|tar|tmp|wpress|zip)(?:\.gz)?$/i;

function compareNames(left, right) {
	return left < right ? -1 : left > right ? 1 : 0;
}

function toPortablePath(filePath) {
	return filePath.split(path.sep).join('/');
}

function assertSafeRelativePath(relativePath) {
	const portablePath = toPortablePath(relativePath);
	const segments = portablePath.split('/');

	if (
		! portablePath ||
		path.isAbsolute(relativePath) ||
		segments.includes('..') ||
		segments.some((segment) => ! segment || segment.startsWith('.') || FORBIDDEN_SEGMENTS.has(segment)) ||
		FORBIDDEN_FILE_NAMES.has(segments.at(-1)) ||
		FORBIDDEN_FILE_PATTERN.test(portablePath)
	) {
		throw new Error(`Refusing to package unsafe or generated path: ${portablePath}`);
	}
}

function assertGeneratedPath(targetPath) {
	const relativePath = path.relative(ROOT_DIRECTORY, targetPath);

	if (
		! relativePath ||
		path.isAbsolute(relativePath) ||
		relativePath.startsWith(`..${path.sep}`) ||
		relativePath === '..'
	) {
		throw new Error(`Generated path escapes the repository: ${targetPath}`);
	}
}

async function regularFileDetails(absolutePath, relativePath) {
	const details = await lstat(absolutePath);

	if (details.isSymbolicLink() || ! details.isFile()) {
		throw new Error(`Package entry must be a regular file: ${relativePath}`);
	}

	assertSafeRelativePath(relativePath);
	return details;
}

async function collectDirectoryFiles(absoluteDirectory, relativeDirectory) {
	const directoryDetails = await lstat(absoluteDirectory);

	if (directoryDetails.isSymbolicLink() || ! directoryDetails.isDirectory()) {
		throw new Error(`Package entry must be a real directory: ${relativeDirectory}`);
	}

	const output = [];
	const entries = await readdir(absoluteDirectory, { withFileTypes: true });
	entries.sort((left, right) => compareNames(left.name, right.name));

	for (const entry of entries) {
		const relativePath = path.join(relativeDirectory, entry.name);
		const absolutePath = path.join(absoluteDirectory, entry.name);
		assertSafeRelativePath(relativePath);

		if (entry.isSymbolicLink()) {
			throw new Error(`Symbolic links are not allowed in the release package: ${toPortablePath(relativePath)}`);
		}

		if (entry.isDirectory()) {
			output.push(...await collectDirectoryFiles(absolutePath, relativePath));
			continue;
		}

		if (! entry.isFile()) {
			throw new Error(`Unsupported package entry type: ${toPortablePath(relativePath)}`);
		}

		await regularFileDetails(absolutePath, relativePath);
		output.push(relativePath);
	}

	return output;
}

async function pathExists(targetPath) {
	try {
		await lstat(targetPath);
		return true;
	} catch (error) {
		if (error && error.code === 'ENOENT') {
			return false;
		}
		throw error;
	}
}

export async function collectPackageFiles() {
	const files = [];

	for (const relativePath of REQUIRED_TOP_LEVEL_FILES) {
		const absolutePath = path.join(ROOT_DIRECTORY, relativePath);
		await regularFileDetails(absolutePath, relativePath);
		files.push(relativePath);
	}

	for (const relativeDirectory of REQUIRED_DIRECTORIES) {
		const directoryFiles = await collectDirectoryFiles(
			path.join(ROOT_DIRECTORY, relativeDirectory),
			relativeDirectory,
		);

		if (directoryFiles.length === 0) {
			throw new Error(`Required package directory is empty: ${relativeDirectory}`);
		}
		files.push(...directoryFiles);
	}

	for (const relativeDirectory of OPTIONAL_DIRECTORIES) {
		const absoluteDirectory = path.join(ROOT_DIRECTORY, relativeDirectory);
		if (await pathExists(absoluteDirectory)) {
			files.push(...await collectDirectoryFiles(absoluteDirectory, relativeDirectory));
		}
	}

	return files.sort((left, right) => compareNames(toPortablePath(left), toPortablePath(right)));
}

function createCrc32Table() {
	const table = new Uint32Array(256);

	for (let index = 0; index < table.length; index += 1) {
		let value = index;
		for (let bit = 0; bit < 8; bit += 1) {
			value = (value & 1) ? (0xedb88320 ^ (value >>> 1)) : (value >>> 1);
		}
		table[index] = value >>> 0;
	}

	return table;
}

const CRC32_TABLE = createCrc32Table();

function crc32(buffer) {
	let value = 0xffffffff;

	for (const byte of buffer) {
		value = CRC32_TABLE[(value ^ byte) & 0xff] ^ (value >>> 8);
	}

	return (value ^ 0xffffffff) >>> 0;
}

function releaseTimestamp() {
	const sourceDateEpoch = process.env.SOURCE_DATE_EPOCH;
	if (sourceDateEpoch === undefined || sourceDateEpoch === '') {
		return new Date(Date.UTC(1980, 0, 1, 0, 0, 0));
	}

	if (! /^\d+$/.test(sourceDateEpoch)) {
		throw new Error('SOURCE_DATE_EPOCH must be a non-negative integer.');
	}

	const timestamp = Number(sourceDateEpoch) * 1000;
	const date = new Date(timestamp);
	const minimum = Date.UTC(1980, 0, 1, 0, 0, 0);
	const maximum = Date.UTC(2107, 11, 31, 23, 59, 58);

	if (! Number.isFinite(timestamp) || Number.isNaN(date.getTime()) || timestamp < minimum || timestamp > maximum) {
		throw new Error('SOURCE_DATE_EPOCH is outside the ZIP timestamp range (1980-2107).');
	}

	return date;
}

function dosTimestamp(date) {
	const year = date.getUTCFullYear();
	const month = date.getUTCMonth() + 1;
	const day = date.getUTCDate();
	const hours = date.getUTCHours();
	const minutes = date.getUTCMinutes();
	const seconds = Math.floor(date.getUTCSeconds() / 2);

	return {
		date: ((year - 1980) << 9) | (month << 5) | day,
		time: (hours << 11) | (minutes << 5) | seconds,
	};
}

async function createZip(entries, outputPath) {
	if (entries.length > 0xffff) {
		throw new Error('ZIP64 is intentionally unsupported; the package has too many files.');
	}

	const timestamp = dosTimestamp(releaseTimestamp());
	const localChunks = [];
	const centralChunks = [];
	let localOffset = 0;

	for (const entry of entries) {
		const archivePath = `${PLUGIN_SLUG}/${toPortablePath(entry.relativePath)}`;
		const fileName = Buffer.from(archivePath, 'utf8');
		const contents = await readFile(entry.absolutePath);
		// Store entries without compression. This makes the archive byte-for-byte
		// reproducible across Node/zlib patch versions, while WordPress and standard
		// ZIP tools still extract it normally.
		const compressed = contents;

		if (
			fileName.length > 0xffff ||
			contents.length > 0xffffffff ||
			compressed.length > 0xffffffff ||
			localOffset > 0xffffffff
		) {
			throw new Error(`ZIP64 is intentionally unsupported; entry is too large: ${archivePath}`);
		}

		const checksum = crc32(contents);
		const flags = 0x0800;
		const compressionMethod = 0;
		const localHeader = Buffer.alloc(30);

		localHeader.writeUInt32LE(0x04034b50, 0);
		localHeader.writeUInt16LE(20, 4);
		localHeader.writeUInt16LE(flags, 6);
		localHeader.writeUInt16LE(compressionMethod, 8);
		localHeader.writeUInt16LE(timestamp.time, 10);
		localHeader.writeUInt16LE(timestamp.date, 12);
		localHeader.writeUInt32LE(checksum, 14);
		localHeader.writeUInt32LE(compressed.length, 18);
		localHeader.writeUInt32LE(contents.length, 22);
		localHeader.writeUInt16LE(fileName.length, 26);
		localHeader.writeUInt16LE(0, 28);

		localChunks.push(localHeader, fileName, compressed);

		const centralHeader = Buffer.alloc(46);
		centralHeader.writeUInt32LE(0x02014b50, 0);
		centralHeader.writeUInt16LE(0x0314, 4);
		centralHeader.writeUInt16LE(20, 6);
		centralHeader.writeUInt16LE(flags, 8);
		centralHeader.writeUInt16LE(compressionMethod, 10);
		centralHeader.writeUInt16LE(timestamp.time, 12);
		centralHeader.writeUInt16LE(timestamp.date, 14);
		centralHeader.writeUInt32LE(checksum, 16);
		centralHeader.writeUInt32LE(compressed.length, 20);
		centralHeader.writeUInt32LE(contents.length, 24);
		centralHeader.writeUInt16LE(fileName.length, 28);
		centralHeader.writeUInt16LE(0, 30);
		centralHeader.writeUInt16LE(0, 32);
		centralHeader.writeUInt16LE(0, 34);
		centralHeader.writeUInt16LE(0, 36);
		centralHeader.writeUInt32LE((0o100644 * 0x10000) >>> 0, 38);
		centralHeader.writeUInt32LE(localOffset, 42);
		centralChunks.push(centralHeader, fileName);

		localOffset += localHeader.length + fileName.length + compressed.length;
	}

	const centralDirectory = Buffer.concat(centralChunks);
	if (centralDirectory.length > 0xffffffff || localOffset + centralDirectory.length > 0xffffffff) {
		throw new Error('ZIP64 is intentionally unsupported; central directory is too large.');
	}

	const endRecord = Buffer.alloc(22);
	endRecord.writeUInt32LE(0x06054b50, 0);
	endRecord.writeUInt16LE(0, 4);
	endRecord.writeUInt16LE(0, 6);
	endRecord.writeUInt16LE(entries.length, 8);
	endRecord.writeUInt16LE(entries.length, 10);
	endRecord.writeUInt32LE(centralDirectory.length, 12);
	endRecord.writeUInt32LE(localOffset, 16);
	endRecord.writeUInt16LE(0, 20);

	const archive = Buffer.concat([...localChunks, centralDirectory, endRecord]);
	await writeFile(outputPath, archive);
	return archive;
}

async function stagePackage(relativePaths) {
	assertGeneratedPath(BUILD_ROOT);
	assertGeneratedPath(DIST_DIRECTORY);
	await rm(BUILD_ROOT, { recursive: true, force: true });
	await rm(DIST_DIRECTORY, { recursive: true, force: true });
	await mkdir(STAGING_DIRECTORY, { recursive: true });
	await mkdir(DIST_DIRECTORY, { recursive: true });

	for (const relativePath of relativePaths) {
		const sourcePath = path.join(ROOT_DIRECTORY, relativePath);
		const destinationPath = path.join(STAGING_DIRECTORY, relativePath);
		await mkdir(path.dirname(destinationPath), { recursive: true });
		await copyFile(sourcePath, destinationPath);
	}
}

export async function buildPlugin() {
	const relativePaths = await collectPackageFiles();
	await stagePackage(relativePaths);

	const entries = relativePaths.map((relativePath) => ({
		absolutePath: path.join(STAGING_DIRECTORY, relativePath),
		relativePath,
	}));
	const archive = await createZip(entries, ZIP_PATH);
	const digest = createHash('sha256').update(archive).digest('hex');
	await writeFile(CHECKSUM_PATH, `${digest}  ${path.basename(ZIP_PATH)}\n`, 'utf8');

	process.stdout.write(`Staged ${relativePaths.length} files in ${toPortablePath(path.relative(ROOT_DIRECTORY, STAGING_DIRECTORY))}\n`);
	process.stdout.write(`Built ${toPortablePath(path.relative(ROOT_DIRECTORY, ZIP_PATH))} (${archive.length} bytes)\n`);
	process.stdout.write(`SHA-256 ${digest}\n`);

	return {
		checksumPath: CHECKSUM_PATH,
		digest,
		fileCount: relativePaths.length,
		stagingDirectory: STAGING_DIRECTORY,
		zipPath: ZIP_PATH,
	};
}

function isMainModule() {
	if (! process.argv[1]) {
		return false;
	}

	const invokedPath = path.resolve(process.argv[1]);
	return process.platform === 'win32'
		? invokedPath.toLowerCase() === SCRIPT_PATH.toLowerCase()
		: invokedPath === SCRIPT_PATH;
}

if (isMainModule()) {
	await buildPlugin();
}
