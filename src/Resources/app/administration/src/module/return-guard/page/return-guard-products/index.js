import './return-guard-products.scss';
import template from './return-guard-products.html.twig';

const { Component, Context } = Shopware;
const { Criteria } = Shopware.Data;

Component.register('return-guard-products', {
    template,

    inject: ['repositoryFactory'],

    data() {
        return {
            isLoading: false,
            items: null,
            repository: null,
            selection: {},
            page: 1,
            limit: 10,
            total: 0,
            sortBy: 'score',
            sortDirection: 'DESC',
            columns: [
                {
                    property: 'product.translated.name',
                    dataIndex: 'product.translated.name',
                    label: this.$tc('return-guard.products.productName'),
                    primary: true,
                    sortable: false,
                },
                {
                    property: 'flagType',
                    dataIndex: 'flagType',
                    label: this.$tc('return-guard.common.flagType'),
                    sortable: true,
                },
                {
                    property: 'score',
                    dataIndex: 'score',
                    label: this.$tc('return-guard.common.score'),
                    sortable: true,
                },
                {
                    property: 'reason',
                    dataIndex: 'reason',
                    label: this.$tc('return-guard.common.reason'),
                    sortable: false,
                },
                {
                    property: 'createdAt',
                    dataIndex: 'createdAt',
                    label: this.$tc('return-guard.common.createdAt'),
                    sortable: true,
                },
            ],
        };
    },

    created() {
        this.repository = this.repositoryFactory.create('return_guard_product_flag');
        this.load();
    },

    methods: {
        async load() {
            this.isLoading = true;

            try {
                const criteria = new Criteria(this.page, this.limit);
                criteria.addAssociation('product');
                criteria.addSorting(Criteria.sort(this.sortBy, this.sortDirection));

                const result = await this.repository.search(criteria, Context.api);

                this.items = result;
                this.total = result.total;
            } finally {
                this.isLoading = false;
            }
        },

        onSelectionChange(selection) {
            this.selection = selection;
        },

        async onDelete(item) {
            this.isLoading = true;

            try {
                await this.repository.delete(item.id, Context.api);
                this.selection = {};
                await this.load();
            } finally {
                this.isLoading = false;
            }
        },

        async onBulkDelete() {
            const ids = Object.keys(this.selection);

            if (ids.length === 0) {
                return;
            }

            this.isLoading = true;

            try {
                await Promise.all(ids.map((id) => this.repository.delete(id, Context.api)));
                this.selection = {};
                await this.load();
            } finally {
                this.isLoading = false;
            }
        },

        async onPageChange(page) {
            this.page = page;
            await this.load();
        },

        async onLimitChange(limit) {
            this.limit = limit;
            this.page = 1;
            await this.load();
        },

        async onSortColumn({ dataIndex, property, direction }) {
            this.sortBy = dataIndex || property;
            this.sortDirection = direction.toUpperCase();
            this.page = 1;
            await this.load();
        },
    },
});