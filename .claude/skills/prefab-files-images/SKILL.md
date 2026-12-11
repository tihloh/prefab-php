---
name: prefab-files-images
description: Implement secure uploads, attachments, storage, downloads, public and private file delivery, image transformations and cached variants in Prefab PHP sites.
---

# Prefab Files and Images

1. Inspect installed Input, Files and Image versions, configured disks, upload limits, web-server mappings and authorization requirements. Prefer existing configured services and supported Input UploadedFile interoperability.
2. Validate file size, actual MIME, allowed formats and upload status with Input; authorize uploads and downloads independently. Do not trust original names, client MIME, user-controlled paths or remote URLs. Keep storage roots outside executable paths and prevent traversal, overwrites and cross-tenant access.
3. Use Files for safe relative paths, named disks, collision policies, atomic writes, metadata and streams. Use public URLs only for intentionally public files; prefer a common /uploads/<filename.ext> namespace where compatible. Use authorized delivery or supported signed URLs for private files. Do not expose internal disk paths.
4. Use Image for supported inspection, orientation, resize/crop and format conversion. Bound pixel counts and resource use, preserve aspect ratio unless explicitly cropping, generate variants once and serve cached public derivatives statically where appropriate. Keep originals only as required.
5. For standalone uploads, start after valid selection; for form attachments preserve the save workflow. Clean up failed/orphaned writes and coordinate database references, storage failures and deletion explicitly. Do not delete files still referenced by other records.
6. Verify invalid MIME, oversize uploads, traversal, unauthorized reads, filename collisions, image orientation, storage failure and delivery caching. Document filesystem permissions and required PHP extensions.

References: [Input](https://github.com/tihloh/prefab-php/tree/main/packages/input), [Files](https://github.com/tihloh/prefab-php/tree/main/packages/files), [Image](https://github.com/tihloh/prefab-php/tree/main/packages/image), [Files visibility](https://github.com/tihloh/prefab-php/blob/main/docs/files-visibility.md).
