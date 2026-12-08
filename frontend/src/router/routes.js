import { useStore } from "src/stores/store";

const routes = [
  {
    path: "/",
    component: () => import("layouts/MainLayout.vue"),
    children: [
      {
        path: "",
        name: "Home",
        component: () => import("pages/IndexPage.vue"),
      },
      {
        path: "books",
        name: "Books",
        children: [
          {
            path: "race-consciousness",
            name: "Race Consciousness",
            component: () => import("src/pages/RaceConsciousness.vue"),
            beforeEnter: (to, from, next) => {
              const store = useStore();
              store.getReviews("race-consciousness");
              next();
            },
          },
          {
            path: "paradigm-shift",
            name: "Paradigm Shift",
            component: () => import("src/pages/ParadigmShift.vue"),
            beforeEnter: (to, from, next) => {
              const store = useStore();
              store.getReviews("paradigm-shift");
              next();
            },
          },
        ],
      },
      {
        path: "media",
        name: "Media",
        component: () => import("pages/MediaPage.vue"),
        children: [
          {
            path: "",
            name: "no-media-page",
            component: () => import("pages/ErrorNotFound.vue"),
          },
          {
            path: "press-releases",
            name: "Press Releases",
            component: () => import("pages/media/PressReleases.vue"),
            beforeEnter: (to, from, next) => {
              useStore().getPressReleases();
              next();
            },
          },
          // {
          //   path: "forthcoming-publications",
          //   name: "Forthcoming Publications",
          //   component: () => import("pages/media/ForthcomingPublications.vue"),
          //   beforeEnter: (to, from, next) => {
          //     useStore().getForthcomingPublications();
          //     next();
          //   },
          // },
          {
            // the category is chosen from Media > Articles in the menu
            path: "articles/:category?",
            name: "Articles",
            component: () => import("pages/media/ArticlesPage.vue"),
            beforeEnter: async (to, from, next) => {
              const store = useStore();
              await store.getArticles();

              const categories = store.media.articleCategories;
              const known = categories.some(
                ({ slug }) => slug == to.params.category
              );
              if (!known && categories.length > 0) {
                // no category, or one that doesn't exist: show the first
                next(`/media/articles/${categories[0].slug}`);
                return;
              }

              next();
            },
          },
          {
            path: "lectures",
            name: "Events",
            component: () => import("pages/media/LecturesPage.vue"),
            beforeEnter: async (to, from, next) => {
              await useStore().getLectures();
              next();
            },
          },
          {
            path: "learning-tools",
            name: "Learning Tools",
            component: () => import("pages/media/LearningTools.vue"),
          },
        ],
      },

      {
        path: "lecture/:id",
        name: "Lecture",
        component: () => import("pages/media/LecturePage.vue"),
        beforeEnter: async (to, from, next) => {
          const store = useStore();
          await store.getLectures();
          store.lecture = store.lectures
            .filter(({ _id }) => _id == to.params.id)
            .shift();
          next();
        },
      },
      {
        path: "schedule-speaking-engagement",
        name: "Schedule Speaking Engagement",
        component: () => import("pages/ScheduleEngagement.vue"),
        beforeEnter: async (to, from, next) => {
          const store = useStore();
          next();
        },
      },
      {
        path: "view-article/:id",
        name: "View Article",
        component: () => import("pages/media/ArticlePage.vue"),
        beforeEnter: async (to, from, next) => {
          const response = await useStore().getArticle(to.params.id);
          if (response) {
            next();
            return;
          }

          next("/media/articles");
        },
      },

      {
        path: "about",
        name: "About",
        component: () => import("pages/AboutPage.vue"),
      },
      {
        path: "contact",
        name: "Contact",
        component: () => import("pages/ContactPage.vue"),
      },
      {
        // AdminShell shows the login card until signed in, then the admin pages
        path: "admin",
        component: () => import("pages/admin/AdminShell.vue"),
        children: [
          {
            path: "",
            name: "Admin Dashboard",
            component: () => import("pages/admin/AdminDashboard.vue"),
          },
          {
            path: "articles",
            name: "Admin Articles",
            component: () => import("pages/admin/ArticlesAdminPage.vue"),
          },
          {
            path: "articles/import",
            name: "Import Article",
            component: () => import("pages/admin/ArticleImportPage.vue"),
          },
          {
            path: "articles/edit/:id",
            name: "Edit Article",
            component: () => import("pages/admin/ArticleEditPage.vue"),
          },
          {
            path: "categories",
            name: "Admin Categories",
            component: () => import("pages/admin/CategoriesAdminPage.vue"),
          },
          // the import page's old address, for bookmarks
          { path: "import", redirect: "/admin/articles/import" },
        ],
      },
    ],
  },

  // Always leave this as last one,
  // but you can also remove it
  {
    path: "/:catchAll(.*)*",
    component: () => import("pages/ErrorNotFound.vue"),
  },
];

export default routes;
