// Encode untrusted text before interpolating it into HTML or quoted attributes.
// This is not a URL validator; paths must be constructed from trusted bases.
window.escapeHtml = function (value) {
    return String(value ?? '').replace(/[&<>"']/g, function (character) {
        return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[character];
    });
};
