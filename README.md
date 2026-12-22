# Chandler Site Metadata

The WordPress plugin that prints descriptions, Open Graph and Twitter previews, and one Person/WebSite/BlogPosting graph on [ChandlerWeiner.com](https://chandlerweiner.com/).

**This plugin is specific to that site.** The biography, the descriptions of older posts and the fallback image (attachment 49) are hardcoded. It's public as a reference and so the site can update from it. To use it elsewhere, fork it and replace those values, along with the `GitHub Plugin URI` and `Update URI` headers.

## What it does

- Prints one meta description and one set of social tags on the homepage, posts, pages and archives. It prints nothing on search, missing, preview and password-protected pages.
- Adds canonical links to the homepage and archives. WordPress handles them on posts and pages.
- Shares a post's featured image if it's at least 600×315. Everything else shares the site portrait.
- Turns off Jetpack's Open Graph tags and SEO meta description, so the tags aren't printed twice. Jetpack's own structured data is left alone.

If you adopt another SEO plugin, deactivate this one first. It has no settings and stores no data, so deactivating it removes all its output.

## Updates

The site updates through [Git Updater](https://git-updater.com/). The `Release Asset: true` header makes it install only the `chandler-site-meta.zip` attached to a GitHub release. If a release has no ZIP, the update fails instead of installing source from a branch.

## Releasing

1. Change `Version` in `chandler-site-meta.php` and commit it on `main`.
2. Tag that commit with the same number, with no `v`, and push both together:

   ```sh
   git tag 1.0.2
   git push --atomic origin main 1.0.2
   ```

The [release workflow](.github/workflows/release.yml) checks the version, builds the ZIP and publishes the release. Git Updater reads the version number from `main`, so don't push a version bump without its tag.

The run takes about a minute. Check that the new [release](https://github.com/crweiner/chandler-site-meta/releases) lists `chandler-site-meta.zip` before updating the site.

## Testing

The browser checks are read-only and need a local copy of the site's content:

```sh
npm install
npx playwright install chromium
TEST_BASE_URL=http://localhost:8881 npm test
```

## License

[GPL-2.0-or-later](LICENSE)
