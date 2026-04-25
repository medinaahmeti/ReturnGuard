import './return-guard-dashboard.scss';
import template from './return-guard-dashboard.html.twig';

const { Component } = Shopware;

Component.register('return-guard-dashboard', {
    template,

    inject: ['loginService'],

    data() {
        return {
            isLoading: false,
            customerFlags: [],
            productFlags: [],
            categoryFlags: [],
            latestSnapshots: [],
            overview: {
                highRiskCustomers: 0,
                highRiskProducts: 0,
                highRiskCategories: 0,
                latestSnapshotCount: 0,
            },
            customerColumns: [
                {
                    property: 'customerEmail',
                    label: this.$tc('return-guard.dashboard.customerEmail'),
                    primary: true,
                },
                {
                    property: 'flagType',
                    label: this.$tc('return-guard.dashboard.flagType'),
                },
                {
                    property: 'score',
                    label: this.$tc('return-guard.dashboard.score'),
                },
                {
                    property: 'reason',
                    label: this.$tc('return-guard.dashboard.reason'),
                },
            ],
            productColumns: [
                {
                    property: 'productName',
                    label: this.$tc('return-guard.dashboard.productName'),
                    primary: true,
                },
                {
                    property: 'flagType',
                    label: this.$tc('return-guard.dashboard.flagType'),
                },
                {
                    property: 'score',
                    label: this.$tc('return-guard.dashboard.score'),
                },
                {
                    property: 'reason',
                    label: this.$tc('return-guard.dashboard.reason'),
                },
            ],
            categoryColumns: [
                {
                    property: 'categoryName',
                    label: this.$tc('return-guard.dashboard.categoryName'),
                    primary: true,
                },
                {
                    property: 'flagType',
                    label: this.$tc('return-guard.dashboard.flagType'),
                },
                {
                    property: 'score',
                    label: this.$tc('return-guard.dashboard.score'),
                },
                {
                    property: 'reason',
                    label: this.$tc('return-guard.dashboard.reason'),
                },
            ],
        };
    },

    computed: {
        httpClient() {
            return Shopware.Application.getContainer('init').httpClient;
        },

        authHeaders() {
            return {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                Authorization: `Bearer ${this.loginService.getToken()}`,
            };
        },
    },

    created() {
        this.loadDashboard();
    },

    methods: {
        async loadDashboard() {
            this.isLoading = true;

            try {
                const response = await this.httpClient.get(
                    '/_action/return-guard/dashboard',
                    {
                        headers: this.authHeaders,
                    }
                );

                const data = response.data ?? {};

                this.overview = data.overview ?? {
                    highRiskCustomers: 0,
                    highRiskProducts: 0,
                    highRiskCategories: 0,
                    latestSnapshotCount: 0,
                };

                this.customerFlags = Array.isArray(data.customerFlags) ? data.customerFlags : [];
                this.productFlags = Array.isArray(data.productFlags) ? data.productFlags : [];
                this.categoryFlags = Array.isArray(data.categoryFlags) ? data.categoryFlags : [];
                this.latestSnapshots = Array.isArray(data.latestSnapshots) ? data.latestSnapshots : [];
            } finally {
                this.isLoading = false;
            }
        },
    },
});