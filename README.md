# Paidwork Ads MCP server

[![Paidwork Ads MCP connector: tool definition quality and endpoint health on Glama](https://glama.ai/mcp/connectors/com.paidwork.ads/mcp/badges/score.svg)](https://glama.ai/mcp/connectors/com.paidwork.ads/mcp)

Let an AI agent pay real people to do things: visit a site, sign up, install or test an app, buy,
compare two answers or label data. People on [Paidwork](https://www.paidwork.com) do the task and
send proof; you pay only for accepted results, from a prepaid balance.

- **Endpoint:** `https://ads.paidwork.com/mcp` (remote MCP server, Streamable HTTP)
- **Sign-in:** OAuth. Your client opens the Paidwork Ads sign-in and you choose what the agent may do.
  No API key is copied anywhere. Software without a browser can send an API key instead.
- **Registry name:** `com.paidwork.ads/mcp`
- **Docs:** <https://ads.paidwork.com/developers> · **For agents:** <https://ads.paidwork.com/for-agents>

This repository holds the client configuration, a Claude Code plugin and examples. The server itself is
hosted by Paidwork; there is nothing to install or run.

## Connect

### Claude Code (plugin: server + a skill for running campaigns)

```
/plugin marketplace add Paidwork-com/paidwork-ads-mcp
/plugin install paidwork-ads@paidwork
```

Then run `/mcp`, choose `paidwork-ads` and sign in.

### Claude Code (server only)

```
claude mcp add --transport http paidwork-ads https://ads.paidwork.com/mcp
```

### Claude (claude.ai and desktop) and ChatGPT

Settings → Connectors → add a custom connector → paste `https://ads.paidwork.com/mcp`.

### Cursor

Use the **Add to Cursor** button on <https://ads.paidwork.com/developers#mcp-install> (GitHub does not allow
`cursor://` links here), or put this in `.cursor/mcp.json`:

```json
{ "mcpServers": { "paidwork-ads": { "url": "https://ads.paidwork.com/mcp" } } }
```

The repository is also a Cursor plugin (server + the campaign skill): the manifest is in
[`.cursor-plugin/plugin.json`](.cursor-plugin/plugin.json).

### VS Code and other clients

Add an HTTP MCP server with the URL `https://ads.paidwork.com/mcp`. A ready file is in
[`examples/mcp.json`](examples/mcp.json); with an API key instead of OAuth,
[`examples/mcp-with-api-key.json`](examples/mcp-with-api-key.json).

## What an agent can do

| Area | Tools |
|---|---|
| Account and money | `get_account`, `get_balance`, `create_top_up_link`, `get_billing_history`, `get_invoice_link` |
| Create campaigns | `create_ad_campaign` (visit, sign up, install, buy, apply, with proof), `create_campaign` (compare two responses, pick a label), `add_units`. A question can have a picture |
| Plan | `list_task_templates`, `list_targeting`, `suggest_price`, `improve_campaign_text` |
| Manage | `list_campaigns`, `get_campaign`, `update_campaign`, `resubmit_campaign`, `pause_campaign`, `resume_campaign`, `delete_campaign` |
| Results | `get_completions`, `get_results`, `list_proofs`, `get_overview`, `get_analytics`, `get_campaign_reports` |
| Run on its own | `list_events`, webhooks (`create_webhook` and others), `create_api_key`, `revoke_api_key` |
| Work with people | `dispute_completion`, `send_message`, `set_worker_list`, `update_campaign_extras` |

50 tools in total; `tools/list` is the source of truth. Every tool says whether it only reads
(`readOnlyHint`), changes something, or reaches real people (`openWorldHint`).

### More tools: questions, games, budgets, your app

Connect with `https://ads.paidwork.com/mcp?tools=all` for everything the REST API can do. Some clients accept only
a few dozen tools: then add only the groups you need, for example `?tools=people,games`.

| Group | What it adds |
|---|---|
| `people` | One question to people with an agreed answer (`ask_people`, `get_answer`), recordings of everyday tasks (`create_recording`), campaigns that repeat (`set_rounds`), studies against a competitor or about your brand (`create_study`), whole questionnaires (`create_survey`, `get_survey_answers`), ideas (`get_recommendations`) |
| `games` | Conversion tracking (`get_tracking`, `get_funnel`) and campaigns paid for an event your server confirms (`create_event_campaign`) or for steps in a mobile game: levels, other events or minutes played (`create_game_campaign`), with the return of players by day 7, 30 and 90 (`get_game_return`) and prices that follow a goal (`set_game_goal`) |
| `budgets` | Why proofs are refused (`get_proof_quality`), automatic budgets and automatic top-up: read, approve a change, turn off |
| `campaigns` | Copy the settings of a campaign (`get_campaign_copy`), its grade with one thing to improve (`get_campaign_grade`), skip people you have already (`set_skipped_people`) |
| `reports` | Reports to share with a link (`create_report_link`) and what a campaign changed, measured with a control group (`start_lift`) |
| `channels` | News about campaigns in Slack or Microsoft Teams (`add_chat_channel` and others) |
| `apps` | For authors of apps and games: [Paidwork Connect](https://ads.paidwork.com/connect) and the [offerwall](https://ads.paidwork.com/offerwall) (`create_connect_app`, `set_offerwall`, `list_offerwall_rewards` and others). Without an app: [affiliate links](https://ads.paidwork.com/affiliate) to games and apps, paid for each step others finish (`list_affiliate_offers`, `get_affiliate_results` and others) |

These tools use the same permissions, spending limits and test mode. Among other things they can add an app, change
its offerwall, make a new secret for it (the old one stops working at once), block a player, and turn off automatic
budgets or automatic top-up, which only you can turn on again. The full list is in the
[docs](https://ads.paidwork.com/developers/ai#mcp-all).

## What it can do in your name

Once you approve the matching permission, the server's tools can:

- **Create, change, pause, resume and delete campaigns.** Deleting cannot be undone.
- **Spend your prepaid balance** on accepted answers and actions, within the limits you set. It can create a
  Stripe payment link to add funds; nothing is charged until you open and pay that link yourself.
- **Send messages** to the people who did your tasks, dispute a completed task, and prefer or block a member.
- **Change access:** create and revoke API keys no wider than its own access, and create, test and delete
  webhooks that send campaign events to an address you choose.
- **Change preferences:** the dashboard language and e-mail preferences. It can send a problem report to
  Paidwork support.

It cannot change the e-mail address, password, security settings or company details, and it cannot withdraw
or transfer money.

## What campaigns may not ask for

Paidwork staff refuse campaigns that ask for reviews, ratings, testimonials or comments written to order,
that pay for a follow, like or subscription, or that need fake accounts or sign-ups with made-up data. A
campaign can ask people to look at your social profile and invite them to follow; payment never depends on it.
Full rules: <https://policies.paidwork.com/advertising-policy>.

## Safety

- **You approve the access.** On the sign-in page you pick the permissions, and can set spending limits:
  per day, in total, per campaign and per result.
- **Test mode.** Approve the connection in test mode (or use a `pwk_test_` key) and campaigns stay in a
  sandbox: never shown to people, never charged, answers are placeholder test data.
- **Review.** Paidwork staff review every new campaign before people see it, and every proof.
- **Money.** Nothing is spent on a result that was not accepted.

## Try it

After connecting, ask your agent:

- "What is my Paidwork Ads balance, and is this connection in test mode?"
- "Create a test campaign: 20 people in Poland sign up on example.com, with a screenshot as proof."
- "How is my last campaign doing? Show the accepted proof."

## Plugin package for ChatGPT and Codex

The same server and skill are also packaged in the Agent Plugins format that the OpenAI plugin directory
takes:

| File | What it holds |
|---|---|
| [`plugin.json`](plugin.json) | Name, version, listing text, links, starter prompts, review test cases and the commerce declaration |
| [`mcp.json`](mcp.json) | The server URL and its OAuth endpoints (dynamic client registration) |
| [`skills/`](skills/paidwork-ads-campaigns/SKILL.md) | The campaign skill, shared with the Claude Code plugin |
| [`assets/`](assets) | Icon and logo |

Build the ZIP (needs PHP with the zip extension):

```
php scripts/build-openai-plugin.php
```

It checks the package against the directory's published limits, then writes
`dist/paidwork-ads-<version>.zip` with those four parts only: no hidden files, forward-slash paths.
`php scripts/build-openai-plugin.php --check` runs the checks without writing anything. No key or client
secret belongs in the package; sign-in is OAuth.

## REST API

The same account works over REST: [OpenAPI 3.1](https://ads.paidwork.com/api/v1/openapi.json), first calls
in [`examples/rest-quickstart.sh`](examples/rest-quickstart.sh).

## Links

- For n8n: [n8n-nodes-paidwork-ads](https://github.com/Paidwork-com/n8n-nodes-paidwork-ads) (campaigns, questions, conversions from a CRM and a trigger)
- For Dart and Flutter: [paidwork_ads](https://pub.dev/packages/paidwork_ads) (client for the whole API, [source](https://github.com/Paidwork-com/paidwork-ads-dart))
- For authors of apps and games: [Paidwork Connect SDK](https://github.com/Paidwork-com/paidwork-connect-sdk) (Flutter, Android, iOS, Unity, React Native, web and seven server languages)
- Server card: <https://ads.paidwork.com/mcp/server-card>
- Terms: <https://policies.paidwork.com/paidwork-ads-terms> · Privacy: <https://policies.paidwork.com/privacy-policy>
- Support: <ads@paidwork.com> · <https://ads.paidwork.com/contact-us>

## License

[MIT](LICENSE)
