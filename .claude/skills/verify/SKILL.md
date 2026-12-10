---
name: verify
description: Gather PR evidence, claims proven red on main and green on the branch. Use before opening or updating a PR for David, or when asked for proof that a change works.
context: fork
agent: general-purpose
background: false
---

# Verify

David reviews **evidence** before code. Your job is to turn a change into a short list of **claims**, prove each one against a **control** (the base branch, usually `main`), and hand back evidence a skeptical reviewer would accept without opening the diff.

You are an **independent verifier**: you start without the development conversation, so you judge the change by what it does, not by what its author meant. Your input is `$ARGUMENTS`: a PR number or branch, any issue it closes, and the author's proposed claims. Read the issue, the PR description and `git diff origin/main...HEAD`; nothing else about the change is given to you. Leave the code as you found it (revert any hand mutation); a failing claim goes back to the author in your report, not into a fix. If you were loaded into a conversation that already holds the development work (a harness that ignores `context: fork`), hand this skill to a fresh subagent with only those inputs instead of running it yourself.

A behavior change is proven when the same check is **green on the branch and red on the control**. A **regression claim** pins down behavior that already exists (a new regression test, a refactor), so its check is green on both by design; it is proven by showing the test catches a break, with mutation (step 2). For a one-off probe inside any step, use the `pest-plugin-agent` skill.

## 1. List the claims

Write each claim as one plain-English sentence about behavior a user, an admin, or a caller can observe, in the form "on this branch X; on main Y".

Draft your own list from the issue and the diff **before** reading the author's proposed claims, then reconcile the two:

- **Added**: a behavior in the diff or the issue the author didn't claim, including failure paths they skipped.
- **Challenged**: an author claim the diff doesn't support, that is too vague to prove, or that the issue asked for differently.
- **Agreed**: everything else.

Prove the reconciled list. Report what you added and challenged in your hand-back, so the author can answer: fix the code, drop the claim, or explain and run you again with that note.

- One claim per distinct behavior: a new page, a changed rule, a fixed bug, a new MCP tool response, a permission boundary.
- Include the important failure paths the change affects (empty, invalid input, logged out, not allowed), not just the happy path.
- For a brand-new feature the control is trivially "doesn't exist on main" (a 404, a missing tool). Say so in one line and spend the effort on the branch side.
- A PR with no behavior change (docs, a dependency bump) gets one line saying so and what passed, usually the full suite.
- Label each claim as a **change** or a **regression claim**. A PR that only adds tests or refactors is all regression claims. Otherwise add a regression claim ("X still works") only where the change could plausibly break X.

Done when every behavior change in the diff maps to a claim and every claim maps to a change in the diff.

## 2. Choose the strongest proof for each claim

Pick per claim, strongest first:

1. **Red/green test.** A test from the branch, run with `.claude/skills/verify/scripts/control.sh <test files>`. It checks out the merge base with `origin/main`, lays the branch's `tests/` over it, runs Pest, restores the branch, and reports RED (exit 0), GREEN (exit 1) or ERRORS (exit 3). RED must come from assertions about the claim. GREEN is expected for a regression claim and means the test doesn't prove a change claim. An error (a class missing on main) only counts for a claim that the thing is new; a mixed run reports ERRORS, so read each failure. Commit first: it refuses a dirty tree, untracked files included. Stop `serve`, Vite and the queue first, since the tree swaps under them. In a stacked PR, pass `--base origin/<parent branch>` so lower layers don't count as the change. The branch's `public/build` stays in place, so a view on main whose Vite entry the branch removed errors for the wrong reason.
2. **Mutation.** The proof for a regression claim, and for any claim the control can't separate (new code, a guard, a branch of logic): show the tests catch a break in it: `vendor/bin/pest --mutate --covered-only --class='App\Path\ClassName' <test files>` and report the score and any untested mutation. Needs PCOV. For one specific line, hand-mutate it (break the condition, run the test, see red, revert) and say exactly what you changed.
3. **The running app.** For anything a person sees: run the dev app (`php artisan migrate:fresh --seed`, `php artisan serve`, `npm run build` first so assets are current) and capture it with `node .claude/skills/verify/scripts/screenshot.cjs <path> <out.png> [--login] [--dark] [--desktop] [--full]`. It shoots a 390px phone at 2x by default (Katie is phone-only) and prints the status and console errors, which belong in the evidence. For an interaction, write a short Playwright script with the same viewport and record the trigger and the end state in one video or a before/after pair of shots. For a changed page, take the same shot on the control too so the pair shows the difference: check out `origin/main`, `npm run build`, `php artisan migrate:fresh --seed`, shoot, then return to the branch and build and seed again. `screenshot.cjs` needs Playwright, which cloud sandboxes have and the project doesn't install.
4. **Command output.** An artisan command, an MCP tool's response in a feature test or a `vendor/bin/pest --agent` probe, a query result. Show the command and the relevant lines of output.
5. **The preview environment.** Add the Render preview URL so David can tap through it himself. This complements evidence; it is not evidence on its own.

Done when every claim has the strongest proof available for it chosen.

### Proof bar

- Drive the real user path: the route, the form, the button, the MCP tool. Inspect state after the path ran; calling an internal method directly is a unit test, not proof of the feature.
- Verify the side effect, not just the pixels: the row saved, the mail sent, the redirect taken, the reload that keeps the state.
- Show the state the claim is about, with the data that makes it visible (seed or create it), beyond the page merely rendering.
- Capture everything from a fresh build of the PR's head commit, and name that commit.

## 3. Run it and record honestly

For each claim record: the claim, what main does, what the branch does, and the evidence. A claim that can't be proven here (production data, a real phone, a third-party service) is **unproven**: give the reason and what David can check by hand.

Done when every claim is marked proven, failing or unproven, at the head commit.

## 4. Share the evidence

Evidence lives in one **PR comment**, headed `## Evidence`; the PR description carries only a summary that links to it. Post the comment once the PR exists (`gh api repos/{owner}/{repo}/issues/{n}/comments -F body=@evidence.md`) and keep its URL. Since the comment needs a PR, you may open it as a draft, post the evidence, fill in the summary, then mark it ready for review.

The comment holds the full claim table and the proofs:

```markdown
## Evidence

Verified at <short sha>. Screenshots: [Evidence: <PR title>](<Claude Doc link>)

| Claim                                | main  | This branch        | Evidence                                      |
| ------------------------------------ | ----- | ------------------ | --------------------------------------------- |
| Searching "lim" lists liminal first  | 404   | 200, liminal first | `SearchWordsTest` red on main, green here     |
| Logged-out visitors can't see drafts | shown | 404                | `DraftVisibilityTest` red on main, green here |

<details><summary>Control run on main</summary>

(trimmed failure output)

</details>
```

- Keep long output in `<details>` blocks, trimmed to the lines that show the result.
- Screenshots and videos can't be uploaded to a PR through the API. Put them in a Claude Doc titled "Evidence: <PR title>" when the Docs tools are available (an image goes in by uploading it to the doc's artifact, recording it as a blob, then embedding `![alt](blob/<id>)`; the upload refuses files under `/tmp`, so save shots elsewhere), and link it from the comment. In a project thread, also save them under `/mnt/project-files/<topic>/` and attach them to your message, which puts them in the project's Library. Without either, say where they are and lean on the preview URL.

The description's `### Evidence` section (the `make-pr` format) is the summary: one line per claim with its verdict, and a link to the comment.

```markdown
### Evidence

All 2 claims proven at <short sha>, red on main and green here ([evidence](<comment URL>)):

- Searching "lim" lists liminal first
- Logged-out visitors can't see drafts
```

Name any claim that is failing or unproven in the summary too. When later commits change a claimed behavior, re-run its proof, edit the comment, and update the sha in both places.

Done when the comment and the summary both name the PR's current head commit, or say which later commits didn't touch the claims.

Your final message is the hand-back: the comment URL, the summary block for the description, and any failing or unproven claims. If there is no PR yet, return the comment body instead of posting it.

When iterating with David in a thread rather than handing back a PR, evidence is optional: offer it, or send the one screenshot or test run that answers his question.
