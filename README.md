
# Virtual File System (CLI) – PHP

This project is a simple **virtual file system** implemented in PHP. It allows users to manage a hierarchical folder structure and store references to real files from the local filesystem from a CLI.

---

## Features

- Create and delete virtual folders (nested structure)
- View folder tree
- Add files from the local filesystem to a virtual folder
- Remove files from a virtual folder
- List files in a folder
- Prevent duplicate filenames in the same folder
- Persistent storage between sessions (JSON-based)

---

## Requirements

- PHP 8.1+
- Composer

---

## Installation

```bash
composer install
chmod +x bin/vfs.php
```

---

## Usage

```bash
php bin/vfs.php help
```

### Examples

```bash
php bin/vfs.php mkdir /root/docs
php bin/vfs.php tree
php bin/vfs.php add-file /root/docs ./example.txt
php bin/vfs.php ls /root/docs
php bin/vfs.php rm-file /root/docs example.txt
php bin/vfs.php rmdir /root/docs
```

---

## Data Persistence

- Virtual filesystem state is stored in:
  `data/state.json`
- Imported files are copied into:
  `storage/files/`

---

## Running Tests

```bash
vendor/bin/phpunit
```

---

## Architecture Overview

- **Domain Layer**
  - `VirtualFileSystem` – main aggregate root
  - `Folder` – represents virtual folders
  - `FileEntry` – represents virtual files

- **Infrastructure Layer**
  - `JsonStorage` – persists state
  - `LocalFileStorage` – handles physical file copies

- **CLI Layer**
  - `Application` – command dispatcher

---
