import './return-guard-categories.scss';
import template from './return-guard-categories.html.twig';

const { Component, Context } = Shopware;
const { Criteria } = Shopware.Data;

Component.register('return-guard-categories', {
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
                    property: 'category.translated.name',
                    dataIndex: 'category.translated.name',
                    label: this.$tc('return-guard.categories.categoryName'),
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
        this.repository = this.repositoryFactory.create('return_guard_category_flag');
        this.load();
    },

    methods: {
        async load() {
            this.isLoading = true;

            try {
                const criteria = new Criteria(this.page, this.limit);
                criteria.addAssociation('category');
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