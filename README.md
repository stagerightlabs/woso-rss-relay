# WoSo RSS Relay

A feed aggregator for Women's Soccer web content.

There are a surprising number of websites in this space that do not offer RSS feeds; the goal of this project is to create those missing feeds and make them available to the public.

## Sources

- [x] NWSL
- [x] Gotham FC
- [ ] U.S. Soccer
- [x] Houston Dash
- [x] Kansas City Current
- [x] Orlando Pride
- [x] Portland Thorns
- [x] Utah Royals

More...?

## Releases

`CHANGELOG.md` is written by [git-cliff](https://git-cliff.org/) from commit subjects, which are pull request titles, so they follow [Conventional Commits](https://www.conventionalcommits.org/). Releases are named for the day they are made, such as `v2026.12.22`.

```sh
cargo install git-cliff --locked   # once
git cliff --unreleased             # preview the next entries
scripts/release.sh                 # commit them on a release branch
```

The script prints the commands that push the branch and open the pull request. Keep its title: merging it tags the release and publishes it on GitHub.

## Content Ownership

The content managed by this project is owned entirely by the third party organizations who originate that content; copyright remains solely with them. Content can be removed at their request.

## Attribution

- This site is built with [Laravel](https://laravel.com/) using components from [Symfony](https://symfony.com/)
- The design is built using [TailwindCSS](https://tailwindcss.com), with [Vite](https://vite.dev/)
- Icons provided by [Lucide.dev](https://lucide.dev/)
- Code formatting powered by [Prettier](https://prettier.io/), [Pint](https://laravel.com/docs/11.x/pint) and [PHP CS Fixer](https://github.com/PHP-CS-Fixer/PHP-CS-Fixer)

## Commit Messages

This project uses [Conventional Commits (with scope)](https://www.conventionalcommits.org/en/v1.0.0/#commit-message-with-scope)
for commit messages and pull request titles. This clarifies the work done in each commit and allows changelogs to be generated for releases.

The format is `type(scope): description`. For example:

```bash
feat(lambda): add new lambda function to handle data processing
```

For the type of work please use one of the following:

- `feat`: A new feature
- `fix`: A bug fix
- `docs`: Documentation only changes
- `style`: Changes that do not affect the meaning of the code (white-space, formatting, missing semi-colons, etc)
- `refactor`: A code change that neither fixes a bug nor adds a feature
- `perf`: A code change that improves performance
- `test`: Adding missing tests or correcting existing tests
- `chore`: Changes to the build process or auxiliary tools and libraries
