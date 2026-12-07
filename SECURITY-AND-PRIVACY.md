# Security and privacy checklist

- [ ] Confirm the repository contains no real user or child records.
- [ ] Keep drawings and uploads out of Git.
- [ ] Keep credentials outside tracked source files.
- [ ] Review PHP authorization checks on every user/admin action.
- [ ] Validate uploaded file content (not only filename extension).
- [ ] Restrict upload directories from executing scripts.
- [ ] Review `shell_exec` usage and constrain executable/model paths.
- [ ] Use HTTPS and secure session cookies for deployment.
- [ ] Confirm redistribution rights for datasets, images, assets, and checkpoints.
- [ ] Clearly state that model output is not a medical or psychological diagnosis.
