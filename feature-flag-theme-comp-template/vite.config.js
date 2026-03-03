import { defineConfig } from 'vite';
import { glob } from 'glob';
import path from 'path';

// Get all entry files for different versions
const getEntryPoints = () => {
  const entries = {};
  const files = glob.sync('./src/**/*.js', { sync: true });
  
  files.forEach(file => {
    const name = path.basename(file, '.js');
    entries[name] = file;
  });
  
  return entries;
};

export default defineConfig({
  root: __dirname,
  build: {
    outDir: 'dist',
    emptyOutDir: true,
    watch: {
      include: 'src/**/*.js',
      exclude: 'node_modules/**',
    },
    rollupOptions: {
      input: getEntryPoints(),
      output: {
        entryFileNames: '[name].js',
        chunkFileNames: 'chunks/[name].js',
        assetFileNames: (assetInfo) => {
          if (assetInfo.name.endsWith('.css')) {
            return '[name].css';
          }
          return 'assets/[name].[ext]';
        },
      },
    },
  },
  resolve: {
    alias: {
      '@': path.resolve(__dirname, './src'),
    },
  },
});
