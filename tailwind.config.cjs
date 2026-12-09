// Reuse the site's existing palette and spacing when generating CSS.
globalThis.tailwind = {};
require('./assets/js/tailwind-config.js');

module.exports = {
    ...tailwind.config,
    content: ['./*.php', './admin/**/*.php', './api/**/*.php', './includes/**/*.php', './templates/**/*.php', './assets/js/**/*.js'],
};
