const gulp = require('gulp');
const sass = require('gulp-sass')(require('sass'));
const autoprefixer = require('gulp-autoprefixer');
const cleanCSS = require('gulp-clean-css');
const sourcemaps = require('gulp-sourcemaps');
const browserSync = require('browser-sync').create();

// File paths
const paths = {
  scss: './scss/**/*.scss',
  css: './css'
};

// Compile SCSS to CSS
function styles() {
  return gulp.src(paths.scss)
    .pipe(sourcemaps.init())
    .pipe(sass().on('error', sass.logError))
    .pipe(autoprefixer())
    .pipe(sourcemaps.write('.'))
    .pipe(gulp.dest(paths.css))
    .pipe(browserSync.stream());
}

// Minify CSS
function minifyCSS() {
  return gulp.src(`${paths.css}/STARTERKIT.theme.css`)
    .pipe(cleanCSS())
    .pipe(gulp.dest(paths.css));
}

// Watch files for changes
function watchFiles() {
  browserSync.init({
    proxy: "yoursite.local", // Adjust with your local development URL
  });
  gulp.watch(paths.scss, styles);
  gulp.watch("./*.html").on('change', browserSync.reload);
}

// Define complex tasks
const watch = gulp.parallel(watchFiles);
const build = gulp.series(styles, minifyCSS);

// Export tasks
exports.styles = styles;
exports.minifyCSS = minifyCSS;
exports.watch = watch;
exports.build = build;
