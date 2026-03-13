export default defineAppConfig({
    ui: {
        colors: {
            primary: "blue",
            neutral: "slate"
        },
        button: {
            slots: {
                base: "cursor-pointer"
            }
        },
        navigationMenu: {
            variants: {
                active: {
                    true: {
                        // link: 第一層選單項目（無子項目的選項）
                        link: 'before:!bg-white dark:before:bg-gray-800',
                        // childLink: 子選單項目（有 children 時的展開項目）
                        childLink: 'before:bg-white dark:before:bg-gray-800'
                    }
                }
            }
        },
        table: {
            slots: {
                base: 'border-separate border-spacing-0',
                thead: '[&>tr]:bg-elevated/50 [&>tr]:after:content-none',
                tbody: '[&>tr]:last:[&>td]:border-b-0',
                th: 'py-2 first:rounded-l-lg last:rounded-r-lg border-y border-default first:border-l last:border-r break-keep',
                td: 'border-b border-default',
                separator: 'h-0'
            }
        }
    },
    colorMode: {
        preference: "light" // 可選：'system' | 'light' | 'dark'
    }
});
