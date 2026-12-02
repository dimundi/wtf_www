# PHP QR Code

Source: https://github.com/psyon/php-qrcode
Revision: `caa144e4e5a92a3aed7bb4259e286dd800954ab5`.
License: MIT, included in LICENSE and the source header.

Local changes: namespace `WTF\Codes\Library`, WordPress ABSPATH guard,
removed direct HTTP request handler, added `matrix()` to expose QR modules.
Encoding algorithm unchanged. PDF output uses no GD and no external service.
