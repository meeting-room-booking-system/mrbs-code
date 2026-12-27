# AGENTS.md

## NEWS update requirements

When updating `NEWS.md`, follow the existing project convention rather than writing a modern release summary.

### Purpose

`NEWS.md` is effectively a curated, de-duped recreation of the git history for a release. It is not a marketing changelog and not a condensed feature list.

- One bullet point per significant change.
- Minor cleanup, refactoring, comment-only edits, and other non-user-visible commits are usually omitted.
- Similar or closely related commits should be merged into a single bullet when they describe the same issue or improvement.
- Keep the wording close to the actual git commit narrative and issue/PR descriptions.
- Include GitHub issue or PR references when they are provided in the commit log or developer notes.

### Format

Use the Markdown style already used in `NEWS.md`:

- Start the file with the `# MRBS NEWS` heading and the three-item legend.
- Use a `## Version x.y.z (Day DDth Month YYYY):` heading for each release.
- Format each entry as a Markdown list item, with the change marker bolded:
  - `- **[+]**` Added feature
  - `- **[*]**` Improved/changed feature
  - `- **[-]**` Bug fixed (we hope)
- Keep each list item to one logical change in the same format as neighbouring entries.
- Wrap long lines in the same visual style used by existing entries, with continuation lines indented two spaces.

### Examples of expected behaviour

- Prefer commit-style wording such as: `Fix bug causing ...` or `Improve performance when using ...`.
- Use issue references like: `See GitHub Issue #4041.` or `See GitHub PR #4060.`
- When multiple related items are in the same area, list them separately rather than summarising them into one generic line.
- Do not replace the release notes with a short marketing summary.

### Examples of what to avoid

- Avoid generic headings like "performance and bug fixes".
- Avoid a short narrative summary of the whole release.
- Avoid omitting important individual fixes that are already identified by the developer or the git history.
- Avoid adding new categories or a different bullet style.

### Release-note source

Use the git history and the developer-provided release notes as the source of truth. When a developer list is available, treat it as the authoritative list of individual changes to include, while still preserving the conventional NEWS wording and grouping.

### Reading commit messages

Commit messages may follow the GitHub convention: the first line is a title, and any following lines are details, often as bullets after a blank line. Not every commit will use this format, so handle both forms:

- Use the title as the basis for the NEWS.md list item, rewritten into the NEWS style above if needed (e.g. `Fix LDAP injection in group filter` becomes `Fix LDAP injection ...`).
- If the body has bullets, each bullet describing a distinct user-visible change becomes its own NEWS bullet, and bullets that are only internal detail are omitted.
- If a commit has no body, use the title alone.
- Keep any reporter credit and advisory or issue IDs given in the commit message, as they are part of the NEWS entry.
- Write each NEWS.md list item as a complete, readable sentence fragment that a site administrator can understand without seeing the commit. Do not paste raw commit text, such as stray line breaks, bullet markers or internal file names, into NEWS.md.

## Coding style

Whitespace (2-space indentation, LF line endings, UTF-8, trailing-whitespace and final-newline handling) is defined by `.editorconfig`; use an editor that honours it. In addition, follow these conventions, which are used throughout the `web/` PHP code but which `.editorconfig` cannot express:

- Opening braces go on their own line (Allman style), both for functions and for control structures, including the `else`, `elseif`, `catch` and `finally` keywords.
- Prefer the short `[...]` array syntax over the long `array(...)` form in PHP code.
- Put a space before the return-type colon in a function signature, e.g. `function foo() : string`.
- Write a comparison against a literal in Yoda style, e.g. `if (false === $result)`.

Where a particular file or area already differs, match the surrounding code rather than this list.

## Release process

Releases are made from `main`, using the release tools in the `mrbs-tools` repository that sits alongside this one.

1. Merge the release changes into `main`.
2. Commit the `web/version_num.inc` change on its own first, so that the version bump is a separate commit.
3. Update NEWS.md for the release, following the NEWS guidance above.
4. Rebuild `ChangeLog` from git, using the `mrbs_git_cl` script in `mrbs-tools/changelog/` (run from the root of this repository). Do not hand-edit it.
5. Commit NEWS.md and `ChangeLog` together.
6. Run `test/ci/run-local.sh`, then push `main` to `origin` and wait for the `Docker image` workflow to pass on every PHP version. Do not tag before it has passed: if it fails, fix it with a further commit. GitHub Actions does not run on the private forks used for security advisories, so this is the first full run for their fixes. Pushing `main` makes those fixes public, so carry on with the release without delay.
7. Tag with `tagrelease.pl X.Y.Z` from `mrbs-tools`, which creates a signed tag, then push the tag to `origin`. Wait for the tag's workflow run to pass, as it publishes the Docker image for the release, before publishing the release on GitHub.
8. Prepare a release note for the GitHub release and present it for review before publishing. Follow the style of previous releases (see `gh release view vX.Y.Z`), using GitHub's richer markdown (headings, bold upgrade notes, bullet lists). Include any upgrade notes, security fixes with GHSA IDs and reporter credit, changes and bug fixes, then the closing "See NEWS.md or ChangeLog in the release for more details." and sign-off.
9. After the GitHub release is published, post an announcement in GitHub Discussions, in the `Announcements` category, titled `MRBS X.Y.Z`. Its body is the release note, with the opening line linking to the release, e.g. `This is a minor [release](https://github.com/meeting-room-booking-system/mrbs-code/releases/tag/vX.Y.Z) of MRBS.` See previous announcements for the style.

Never commit without GPG signing; if signing fails, ask the user to unlock their key.
