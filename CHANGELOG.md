# Changelog

## 1.0.1

- BBCodes `[fs]FILEID[/fs]` and `[fury]FILEID[/fury]` render the official FuryStream iframe. Only letters, digits, `-` and `_` are accepted as the id.
- Both BBCodes show on the posting editor and are removed when the extension data is deleted.
- ACP module "FuryStream": optional read-only API key (stored server side, shown masked, CSRF-protected form) and a "My videos" list with a copy-BBCode button.
- Pure PHP helpers `furystream\video\util\embed` and `furystream\video\util\api` with tests in `tests/run.php`.
