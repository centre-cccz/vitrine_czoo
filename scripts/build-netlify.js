'use strict';

const fs = require('node:fs');
const path = require('node:path');

const root = path.resolve(__dirname, '..');
const output = path.join(root, 'public');
const pages = [
    'index.html',
    'accueil.html',
    'actualites.html',
    'apropos.html',
    'contact.html',
    'event.html',
    'galerie.html',
    'partenaires.html',
    'programmes.html',
    'rapport.html',
    'rapports.html',
];
let copiedFiles = 0;

function copyDirectory(source, destination, extensions) {
    fs.mkdirSync(destination, { recursive: true });

    for (const entry of fs.readdirSync(source, { withFileTypes: true })) {
        const sourcePath = path.join(source, entry.name);
        const destinationPath = path.join(destination, entry.name);

        if (entry.isDirectory()) {
            copyDirectory(sourcePath, destinationPath, extensions);
        } else if (entry.isFile() && (!extensions || extensions.has(path.extname(entry.name).toLowerCase()))) {
            fs.copyFileSync(sourcePath, destinationPath);
            copiedFiles += 1;
        }
    }
}

fs.rmSync(output, { recursive: true, force: true });
fs.mkdirSync(output, { recursive: true });

for (const page of pages) {
    fs.copyFileSync(path.join(root, page), path.join(output, page));
    copiedFiles += 1;
}

for (const directory of ['css', 'js', 'images']) {
    copyDirectory(path.join(root, directory), path.join(output, directory));
}

copyDirectory(path.join(root, 'includes'), path.join(output, 'includes'), new Set(['.html']));
copyDirectory(path.join(root, 'components'), path.join(output, 'components'), new Set(['.html']));
copyDirectory(path.join(root, 'activites'), path.join(output, 'activites'), new Set(['.html', '.pdf']));

console.log(`Built ${copiedFiles} static files in ${path.relative(root, output)}.`);
