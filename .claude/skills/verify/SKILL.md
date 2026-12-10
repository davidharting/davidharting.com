---
name: verify
description: Prove a change works with evidence David can review instead of the diff. Use before opening or updating a PR for David, or when asked to verify, prove, or show evidence for a change.
---

# Verify

David reviews **evidence**, not code. Your job is to turn a change into a short list of **claims**, prove each one against a **control** (the base branch, usually `main`), and hand back evidence a skeptical reviewer would accept without opening the diff.

A claim is proven when the same check is **green on the branch and red on the control**. A check that is green on both proves nothing about the change; it only guards against regressions.

## 1. List the claims

Write each claim as one plain-English sentence about behavior a user, an admin, or a caller can observe, in the form "on this branch X; on main Y". Read the issue or ticket and `git diff origin/main...HEAD` to find them.

- One claim per distinct behavior: a new page, a changed rule, a fixed bug, a new MCP tool response, a permission boundary.
- Include the important failure paths the change affects (empty, invalid input, logged out, not allowed), not just the happy path.
- For a brand-new feature the control is trivially "doesn't exist on main" (a 404, a missing tool). Say so in one line and spend the effort on the branch side.
- Add a **regression claim** ("X still works") only where the change could plausibly break X. These are green on both sides by design; label them as such.

Done when every behavior change in the diff maps to a claim and every claim maps to a change in the diff.

## 2. Choose the strongest proof for each claim

Pick per claim, strongest first:

1. **Red/green test.** A test from the branch, run with `.claude/skills/verify/control.sh <test files>`, which lays the branch's `tests/` over the base and runs Pest. It must go red on the control for the reason the claim names (an assertion about the behavior, not a fatal setup error), then green on the branch. The script restores the branch when it exits. Commit first: it refuses a dirty tree.
2. **Mutation.** When the control can't separate the claim (new code, a guard, a branch of logic), show the tests catch a break in it: `vendor/bin/pest --mutate --covered-only --class='App\Path\ClassName' <test files>` and report the score and any untested mutation. Needs PCOV. For one specific line, hand-mutate it (break the condition, run the test, see red, revert) and say exactly what you changed.
3. **The running app.** For anything a person sees: run the dev app (`php artisan migrate:fresh --seed`, `php artisan serve`, `npm run build` first so assets are current) and capture it with `node .claude/skills/verify/screenshot.cjs <path> <out.png> [--login] [--dark] [--desktop] [--full]`. It shoots a 390px phone at 2x by default (Katie is phone-only) and prints the status and console errors, which belong in the evidence. For an interaction, write a short Playwright script with the same viewport and record the trigger and the end state in one video or a before/after pair of shots. For a changed page, take the same shot on the control too (check out `origin/main`, rebuild, reseed, shoot, return) so the pair shows the difference.
4. **Command output.** An artisan command, an MCP tool's response in a feature test or a `vendor/bin/pest --agent` probe, a query result. Show the command and the relevant lines of output.
5. **The preview environment.** Add the Render preview URL so David can tap through it himself. This complements evidence; it is not evidence on its own.

### Proof bar

- Drive the real user path: the route, the form, the button, the MCP tool. Inspect state after the path ran; calling an internal method directly is a unit test, not proof of the feature.
- Verify the side effect, not just the pixels: the row saved, the mail sent, the redirect taken, the reload that keeps the state.
- A screenshot that only shows "it renders" is not a proof. Show the state the claim is about, with the data that makes it visible (seed or create it).
- Evidence from a stale build, an old commit, or a failing setup is not evidence. Capture it from the PR's head commit and name that commit.

## 3. Run it and record honestly

Run every proof. For each claim record: the claim, what main does, what the branch does, and the evidence. If a claim fails, fix the code or report it as failing. If a claim can't be proven here (needs production data, a real phone, a third-party service), list it as **unproven** with the reason and what David can check by hand. A short honest list beats a long padded one.

## 4. Share the evidence

Default to the PR description, under `### Evidence` (the `make-pr` format):

```markdown
### Evidence

Verified at <short sha>.

| Claim                                | main  | This branch        | Evidence                                      |
| ------------------------------------ | ----- | ------------------ | --------------------------------------------- |
| Searching "lim" lists liminal first  | 404   | 200, liminal first | `SearchWordsTest` red on main, green here     |
| Logged-out visitors can't see drafts | shown | 404                | `DraftVisibilityTest` red on main, green here |

<details><summary>Control run on main</summary>

(trimmed failure output)

</details>
```

- Keep long output in `<details>` blocks, trimmed to the lines that show the result.
- Screenshots and videos can't be uploaded to a PR through the API. Put them in a Claude Doc titled "Evidence: <PR title>" when the Docs tools are available (an image goes in by uploading it to the doc's artifact, recording it as a blob, then embedding `![alt](blob/<id>)`; the upload refuses files under `/tmp`, so save shots elsewhere), and link it from the Evidence section; in a project thread, also attach them to your message from `/mnt/project-files/<topic>/`. Without either, say where they are and lean on the preview URL.
- When the evidence outgrows a readable PR description (many claims, many images), move it to a PR comment or the Claude Doc and leave the claim table and a link in the description.
- Re-run and refresh the evidence when later commits change a claimed behavior, and update the sha.

When iterating with David in a thread rather than handing back a PR, evidence is optional: offer it, or send the one screenshot or test run that answers his question.
