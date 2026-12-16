import { createHash } from 'node:crypto';
import { mkdir, readFile, writeFile } from 'node:fs/promises';
import { build, transformWithEsbuild } from 'vite';
import tailwindcss from '@tailwindcss/vite';
import { gzipSync } from 'node:zlib';
import postcss from 'postcss';

// Keep classic scripts in document order and preserve the separate editor bundle.
const files = [
    'css/style.css', 'css/theme.css', 'css/blog-post.css', 'css/services-overview.css',
    'css/industries-overview.css', 'css/industries.css', 'css/seo-service.css',
    'css/seo-landing.css', 'css/service-page-vibrant.css', 'css/service-page-cinematic-v2.css',
    'js/main.js', 'js/industries.js', 'js/service-cinematic.js', 'js/contact-country.js',
];

// Static templates only use a small subset of the editor's Tailwind utilities.
const outDir = 'public/build/site';
const { output } = await build({
    configFile: false,
    publicDir: false,
    plugins: [tailwindcss()],
    build: {
        write: false,
        rollupOptions: { input: 'resources/css/marketing.css' },
    },
});
const marketing = output.find(asset => asset.fileName.endsWith('.css'));
await mkdir(outDir, { recursive: true });
await writeFile(outDir + '/marketing.css', marketing.source);
await writeFile(outDir + '/marketing.css.gz', gzipSync(marketing.source));


for (const file of files) {
    let source = await readFile('public/' + file, 'utf8');
    const hash = createHash('sha1').update(source).digest('hex').slice(0, 12);
    if (file === 'css/style.css') {
        const sheet = postcss.parse(source);
        sheet.walkRules(rule => {
            if (rule.selectors.every(selector => selector.startsWith('.admin-'))) rule.remove();
        });
        source = sheet.toString();
    }
    const loader = file.split('.').pop();
    const { code, warnings } = await transformWithEsbuild(source, file, {
        loader, minify: true, target: 'es2020', sourcemap: false,
    });
    for (const warning of warnings) console.warn(file, warning.text);
    const target = outDir + '/' + hash + '/' + file;
    await mkdir(target.slice(0, target.lastIndexOf('/')), { recursive: true });
    await writeFile(target, code);
    await writeFile(target + '.gz', gzipSync(code, { level: 9 }));
}
