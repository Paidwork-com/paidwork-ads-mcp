---
name: paidwork-ads-campaigns
description: Run marketing and research campaigns with real people through the Paidwork Ads MCP server. Use when the user wants real people to visit a site, sign up, install or test an app, buy, compare two answers or label data, or asks about the balance, results, proof or analytics of a Paidwork Ads campaign.
---

# Paidwork Ads campaigns

Paidwork Ads pays real people on Paidwork to do a task and send proof. The advertiser pays only for
accepted results, from a prepaid balance. Use the `paidwork-ads` MCP server for everything below.

## Before the first call

- If the tools are not available, the server needs sign-in: ask the user to connect Paidwork Ads
  (`paidwork-ads`) in the place where their app lists connected MCP servers or plugins, and to approve the
  connection in the browser. On the approval page they choose what you may do, optional spending limits,
  and test mode.
- Call `get_account` first. It says whether this connection is live or in test mode, which scopes it has
  and which spending limits the owner set. Every result also carries `"test": true` or `false`.
- In test mode nothing is shown to people and nothing is charged; `simulate_submissions` approves a test
  campaign and adds placeholder test answers. Say that they are placeholders, not answers from real
  people. Prefer test mode while trying things out.

## Two kinds of campaign

| The user wants | Tool |
|---|---|
| People visit a link, sign up, install, buy or apply, and send a screenshot or link as proof | `create_ad_campaign` |
| People compare two responses or pick a label (evaluating AI output, labelling data) | `create_campaign`, then `add_units` for more tasks |

A question can have a picture. Add `image_url` to a unit to show it above the question; in `pairwise` the answers can be
pictures too (`response_a_image_url`, `response_b_image_url`). Each is a public address of a JPG, PNG, WebP or GIF up to
10 MB. Paidwork copies and checks a picture before people see it, usually in a few minutes. Use only pictures the owner
may show to other people.

## Usual flow

1. `get_account`, then `get_balance`. If funds are short, `create_top_up_link` returns a payment link for
   the owner to open; nothing is charged until they pay.
2. `list_targeting` for country and language codes, `suggest_price` for a reward that fits the task and
   country, `improve_campaign_text` if the instructions need work (it saves nothing).
3. Show the user the title, instructions, audience, reward per result and total budget, and get a clear
   yes before `create_ad_campaign` or `create_campaign`. A live campaign spends real money.
4. Paidwork staff review every new campaign. `get_campaign` shows the status; `list_events` (poll with
   `after=next_after`) reports approvals, change requests and accepted or rejected results.
5. Read results with `get_completions` or `get_results`, proof files with `list_proofs`, numbers with
   `get_overview` and `get_analytics`.

## Changing a campaign

- `update_campaign` changes the budget.
- `resubmit_campaign` edits anything else and sends the campaign back to review. After a rejection, read
  `rejection_reason` first and fix exactly that.
- `pause_campaign`, `resume_campaign`, `delete_campaign`.

## What a campaign may not ask for

Do not create a campaign that pays for reviews, ratings, testimonials or comments written to order, that
pays for a follow, a like or a subscription, or that needs fake accounts or sign-ups with made-up data.
Say that the advertising policy does not allow it and offer an allowed version, for example people
testing the app and sending their honest feedback to the owner. A campaign may invite people to follow a
profile; payment never depends on it. Rules: https://policies.paidwork.com/advertising-policy

## Rules to keep

- No tool adds credit without a payment, and no tool withdraws or transfers money. Say so when asked.
- Only this account's campaigns can be read or changed.
- Errors that start with `key_limit_` mean the owner's spending limit was reached. Tell the user; do not
  try another route around it.
- `insufficient_scope` means this connection was not given that permission. The owner reconnects with
  more access; do not retry.
- Never invent results. If a campaign is still in review or has no completions yet, say so.
- `dispute_completion` is for an accepted proof that does not show what the instructions asked for
  (refund if upheld). `send_message` sends a short checked note to the person who did the task.

Docs: https://ads.paidwork.com/developers · OpenAPI: https://ads.paidwork.com/api/v1/openapi.json
