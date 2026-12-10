---
name: docs-pass
description: Document a finished branch in one pass, after verify and before the PR reviews. Adds PHPDoc to public items and fixes unclear code, preferring a code change over a comment.
context: fork
agent: general-purpose
background: false
---

# Docs pass

Code on this repo is written **comment-free**: while developing, `php scripts/no-new-comments.php` must stay green. Once the author is satisfied and `verify` has proven the change, you document it in one pass. You are a **newcomer** to this code and an independent reader: you start fresh, with this skill and its arguments but none of the development conversation (`context: fork` starts a new subagent; it doesn't copy the author's context). What puzzles you will puzzle the next reader, so document what the code tells you, not what the author meant. If you were loaded into a conversation that already holds the development work (a harness that ignores `context: fork`), hand this skill to a fresh subagent with only the inputs below instead of running it yourself.

Your input is `$ARGUMENTS`: a PR number or branch, and the base when it isn't `origin/main` (a stacked PR's parent branch). Your scope is the code the branch adds or changes: `git diff <base>...HEAD`, PHP and Blade. Leave the rest of the codebase alone, comments included.

## 1. Document every public item

Give every public class, interface, trait, enum, method, function and constant that the branch adds or changes a **succinct** PHPDoc:

- One summary line on what it is for or what it returns, written for a caller. Add a second sentence only for what a caller can't see in the signature: a side effect, a thrown exception, a unit, what `null` means.
- The summary carries meaning the name and types don't. When a line would only restate the name ("Gets the user."), say something the caller needs instead, or rename the item until the summary is obvious and keep the line short.
- Keep the existing type tags (`@param`, `@return`, `@var`, array shapes); put the summary above them.
- Framework hooks (`render()`, `rules()`, `up()`, `definition()`, a job's `handle()`) get one line on what this one does, not what the hook is.

Done when every public item in the diff has a summary line.

## 2. Fix the unclear spots

Read the diff top to bottom as the newcomer, and list each spot where you had to stop: a name that doesn't say what the thing is, a block whose purpose you had to work out, a magic value, a condition whose **why** is missing (a workaround, an ordering that matters, a rule from outside the code).

For each spot, try the code first, in this order:

1. A clearer name for the variable, method, class or test.
2. Extracting a named method, variable or constant (or an enum case) that states the intent.
3. A simpler structure: an early return, a framework helper, a standard data structure.

Keep each change behavior-preserving, and run the affected tests after it. Only when no code change can carry the meaning (usually a why: a bug in a dependency, a reason from production, a decision David made), add a **light comment**: one line, the why, never a description of what the next line does.

Done when every spot on your list is resolved by code or by a light comment.

## 3. Check and commit

1. Tests: `vendor/bin/pest --tia --compact` is green.
2. Format: `mise run format` (or `vendor/bin/pint && npm run format`).
3. `php scripts/no-new-comments.php --base=<base>` now lists comments: read the list and confirm each is a docblock or light comment you meant to add, and nothing else.
4. Commit as `Document <what the PR does>` (code improvements in their own commit before it, if any), and push.

## Hand back

Your final message names the docs commit's sha (the author lints against it from then on), and lists the code improvements (file and what changed), the light comments you added and the why each carries, and the commits. Say plainly that the code improvements preserve behavior and which tests cover them, so the author can tell whether the evidence from `verify` still holds at the new head.
