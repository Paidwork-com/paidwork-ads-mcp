#!/usr/bin/env sh
# Paidwork Ads REST API, first calls. Use a test key (pwk_test_...) from Settings > API keys:
# test keys work in a sandbox, nothing is shown to people and nothing is charged.
#   export PAIDWORK_ADS_KEY=pwk_test_...
set -eu
BASE="https://ads.paidwork.com/api/v1"

# Who am I, live or test mode, scopes and limits
curl -s "$BASE/me" -H "Authorization: Bearer $PAIDWORK_ADS_KEY"

# Balance
curl -s "$BASE/balance" -H "Authorization: Bearer $PAIDWORK_ADS_KEY"

# Campaigns
curl -s "$BASE/campaigns" -H "Authorization: Bearer $PAIDWORK_ADS_KEY"

# Everything else: https://ads.paidwork.com/api/v1/openapi.json
