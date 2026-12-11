<?php

declare(strict_types=1);

namespace Scaluto\Resources;

use Scaluto\Generated\AuditEvent;
use Scaluto\Generated\LedgerEntry;
use Scaluto\Generated\Me;
use Scaluto\Generated\Member;
use Scaluto\Generated\Plan;
use Scaluto\Generated\UsageDay;
use Scaluto\Pagination\Page;
use Scaluto\Pagination\Paginator;
use Scaluto\RequestOptions;

/** The `Account` tag's endpoints: who's calling, the workspace's plan, usage, credits, members and audit log. */
final class Account extends AbstractResource
{
    /**
     * Who is calling, and in which workspace. The connection test a
     * Zapier/n8n/Make integration runs when a key is pasted in.
     */
    public function me(array|RequestOptions $options = []): Me
    {
        $result = $this->http->request('GET', '/me', options: $options);

        return Me::fromArray($result['data']);
    }

    /** This workspace's current plan, monthly credit grant, remaining credits, and renewal/paid-through dates. Needs `account:read`. */
    public function getPlan(array|RequestOptions $options = []): Plan
    {
        $result = $this->http->request('GET', '/plan', options: $options);

        return Plan::fromArray($result['data']);
    }

    /**
     * Rendered images and credits spent, grouped by day. Not paginated —
     * the spec documents no pagination params here, only `from`/`to`.
     * Needs `account:read`.
     *
     * @param array{from?: string, to?: string, group_by?: string} $params
     * @return list<UsageDay>
     */
    public function getUsage(array $params = [], array|RequestOptions $options = []): array
    {
        $result = $this->http->request('GET', '/usage', query: $params, options: $options);

        return array_map(UsageDay::fromArray(...), $result['data']['data'] ?? []);
    }

    /**
     * Paged credit movements. Needs `account:read`.
     *
     * @param array{limit?: int, starting_after?: string} $params
     * @return Page<LedgerEntry>
     */
    public function getCreditsLedger(array $params = [], array|RequestOptions $options = []): Page
    {
        $fetch = fn (array $query): array => $this->http->request('GET', '/credits/ledger', query: $query, options: $options)['data'];

        return Paginator::paginate($fetch, LedgerEntry::fromArray(...), $params);
    }

    /**
     * Lists workspace members. Needs the **sensitive** `members:manage`
     * scope — not included by default; a workspace must grant it explicitly.
     *
     * @param array{limit?: int, starting_after?: string} $params
     * @return Page<Member>
     */
    public function listMembers(array $params = [], array|RequestOptions $options = []): Page
    {
        $fetch = fn (array $query): array => $this->http->request('GET', '/members', query: $query, options: $options)['data'];

        return Paginator::paginate($fetch, Member::fromArray(...), $params);
    }

    /**
     * Lists the workspace's audit log. Needs the **sensitive** `audit:read`
     * scope — same rule as {@see listMembers()}.
     *
     * @param array{limit?: int, starting_after?: string} $params
     * @return Page<AuditEvent>
     */
    public function listAuditLog(array $params = [], array|RequestOptions $options = []): Page
    {
        $fetch = fn (array $query): array => $this->http->request('GET', '/audit-log', query: $query, options: $options)['data'];

        return Paginator::paginate($fetch, AuditEvent::fromArray(...), $params);
    }
}
